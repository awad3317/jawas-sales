<?php

namespace App\Services;

use App\Exceptions\DomainValidationException;
use App\Http\Requests\Distributor\StoreCustodyRequest;
use App\Http\Requests\Distributor\StoreCustomerRequest;
use App\Http\Requests\Distributor\StoreInvoiceRequest;
use App\Http\Requests\Distributor\StorePaymentRequest;
use App\Http\Requests\Distributor\StoreSalesReturnRequest;
use App\Http\Requests\Distributor\UpdateCustomerRequest;
use App\Models\Custody;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SyncBatch;
use App\Models\User;
use App\Services\Distributor\BootstrapService;
use App\Services\Distributor\CustodyService;
use App\Services\Distributor\CustomerService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class SyncService
{
    public function __construct(
        public CustomerService $customerService,
        public CustodyService $custodyService,
        public InvoiceService $invoiceService,
        public PaymentService $paymentService,
        public SalesReturnService $salesReturnService,
        public BootstrapService $bootstrapService,
    ) {}

    /**
     * Process an offline outbox sync batch in strict dependency order with per-item failure isolation.
     *
     * @param  array{
     *     batch_uuid?: ?string,
     *     include_bootstrap?: bool|int|string|null,
     *     customers?: list<mixed>,
     *     customer_updates?: list<mixed>,
     *     custodies?: list<mixed>,
     *     invoices?: list<mixed>,
     *     payments?: list<mixed>,
     *     returns?: list<mixed>,
     *     prints?: list<mixed>
     * }  $payload
     * @return array<string, mixed>
     */
    public function processBatch(User $distributor, array $payload): array
    {
        $batchUuid = ! empty($payload['batch_uuid']) && Str::isUuid((string) $payload['batch_uuid'])
            ? strtolower(trim((string) $payload['batch_uuid']))
            : (string) Str::uuid();

        $includeBootstrap = array_key_exists('include_bootstrap', $payload) && $payload['include_bootstrap'] !== null
            ? filter_var($payload['include_bootstrap'], FILTER_VALIDATE_BOOLEAN)
            : true;

        /** @var array<string, int> $customerUuidToId */
        $customerUuidToId = [];
        /** @var array<string, int> $invoiceUuidToId */
        $invoiceUuidToId = [];
        /** @var array<string, int> $paymentUuidToId */
        $paymentUuidToId = [];

        /** @var array<string, bool> $duplicateInvoiceUuids */
        $duplicateInvoiceUuids = [];
        /** @var array<string, bool> $duplicatePaymentUuids */
        $duplicatePaymentUuids = [];

        $results = [
            'customers' => [],
            'customer_updates' => [],
            'custodies' => [],
            'invoices' => [],
            'payments' => [],
            'returns' => [],
            'prints' => [],
        ];

        $summary = [
            'total' => 0,
            'synced' => 0,
            'duplicate' => 0,
            'failed' => 0,
        ];

        $errorLog = [];

        // 1. Process Customers First
        foreach ($payload['customers'] ?? [] as $rawItem) {
            $summary['total']++;
            $itemResult = $this->processCustomerItem($distributor, $rawItem, $customerUuidToId);
            $results['customers'][] = $itemResult;
            $summary[$itemResult['status']]++;

            if ($itemResult['status'] === 'failed') {
                $errorLog[] = ['entity_type' => 'customer', 'client_uuid' => $itemResult['client_uuid'], 'message' => $itemResult['message']];
            }
        }

        // 1b. Process Offline Customer Profile Updates Immediately After Customers
        foreach ($payload['customer_updates'] ?? [] as $rawItem) {
            $summary['total']++;
            $itemResult = $this->processCustomerUpdateItem($distributor, $rawItem, $customerUuidToId);
            $results['customer_updates'][] = $itemResult;
            $summary[$itemResult['status']]++;

            if ($itemResult['status'] === 'failed') {
                $errorLog[] = [
                    'entity_type' => 'customer_update',
                    'client_uuid' => $itemResult['update_uuid'] ?? $itemResult['client_uuid'],
                    'message' => $itemResult['message'],
                ];
            }
        }

        // 2. Process Custodies Second (Increments Van Stock before Invoices run)
        foreach ($payload['custodies'] ?? [] as $rawItem) {
            $summary['total']++;
            $itemResult = $this->processCustodyItem($distributor, $rawItem);
            $results['custodies'][] = $itemResult;
            $summary[$itemResult['status']]++;

            if ($itemResult['status'] === 'failed') {
                $errorLog[] = ['entity_type' => 'custody', 'client_uuid' => $itemResult['client_uuid'], 'message' => $itemResult['message']];
            }
        }

        // 3. Process Invoices Third (Resolves customer_client_uuid & deducts Van Stock)
        foreach ($payload['invoices'] ?? [] as $rawItem) {
            $summary['total']++;
            $itemResult = $this->processInvoiceItem(
                $distributor,
                $rawItem,
                $customerUuidToId,
                $invoiceUuidToId,
                $paymentUuidToId,
                $duplicateInvoiceUuids
            );
            $results['invoices'][] = $itemResult;
            $summary[$itemResult['status']]++;

            if ($itemResult['status'] === 'failed') {
                $errorLog[] = ['entity_type' => 'invoice', 'client_uuid' => $itemResult['client_uuid'], 'message' => $itemResult['message']];
            }
        }

        // 4. Process Standalone / Invoice-Linked Payments Fourth
        foreach ($payload['payments'] ?? [] as $rawItem) {
            $summary['total']++;
            $itemResult = $this->processPaymentItem(
                $distributor,
                $rawItem,
                $customerUuidToId,
                $invoiceUuidToId,
                $paymentUuidToId,
                $duplicatePaymentUuids
            );
            $results['payments'][] = $itemResult;
            $summary[$itemResult['status']]++;

            if ($itemResult['status'] === 'failed') {
                $errorLog[] = ['entity_type' => 'payment', 'client_uuid' => $itemResult['client_uuid'], 'message' => $itemResult['message']];
            }
        }

        // 4b. Process Invoice-Linked Sales Returns Fifth
        foreach ($payload['returns'] ?? [] as $rawItem) {
            $summary['total']++;
            $itemResult = $this->processReturnItem($distributor, $rawItem, $invoiceUuidToId);
            $results['returns'][] = $itemResult;
            $summary[$itemResult['status']]++;

            if ($itemResult['status'] === 'failed') {
                $errorLog[] = ['entity_type' => 'return', 'client_uuid' => $itemResult['client_uuid'], 'message' => $itemResult['message']];
            }
        }

        // 5. Process Offline Print Events Last
        foreach ($payload['prints'] ?? [] as $rawItem) {
            $summary['total']++;
            $itemResult = $this->processPrintItem(
                $distributor,
                $rawItem,
                $invoiceUuidToId,
                $paymentUuidToId,
                $duplicateInvoiceUuids,
                $duplicatePaymentUuids
            );
            $results['prints'][] = $itemResult;
            $summary[$itemResult['status']]++;

            if ($itemResult['status'] === 'failed') {
                $errorLog[] = ['entity_type' => 'print', 'client_uuid' => $itemResult['client_uuid'], 'message' => $itemResult['message']];
            }
        }

        $syncedAt = now('Asia/Aden');

        SyncBatch::query()->updateOrCreate(
            ['batch_uuid' => $batchUuid],
            [
                'distributor_id' => $distributor->id,
                'items_count' => min(65535, $summary['total']),
                'status' => $summary['failed'] > 0 ? 'partial_failed' : 'completed',
                'payload_summary' => $summary,
                'error_log' => $errorLog !== [] ? $errorLog : null,
                'completed_at' => $syncedAt,
            ]
        );

        $distributor->update([
            'last_synced_at' => $syncedAt,
        ]);

        $response = [
            'batch_uuid' => $batchUuid,
            'summary' => $summary,
            'results' => $results,
            'synced_at' => $syncedAt->copy()->setTimezone('Asia/Aden')->toIso8601String(),
        ];

        if ($includeBootstrap) {
            $response['bootstrap'] = $this->bootstrapService->getPayload($distributor->fresh(['region']));
        }

        return $response;
    }

    /**
     * @param  array<string, int>  $customerUuidToId
     * @return array<string, mixed>
     */
    private function processCustomerItem(User $distributor, mixed $rawItem, array &$customerUuidToId): array
    {
        if (! is_array($rawItem)) {
            return $this->failedItem(null, 'صيغة بيانات البقالة غير صالحة.', ['customer' => ['صيغة بيانات البقالة غير صالحة.']]);
        }

        $clientUuid = $this->extractUuid($rawItem['client_uuid'] ?? null);
        $normalized = $rawItem;

        if ($clientUuid !== null) {
            $normalized['client_uuid'] = $clientUuid;
        }

        if (array_key_exists('phone', $normalized)) {
            $rawPhone = $normalized['phone'];
            $normalized['phone'] = is_string($rawPhone) || is_numeric($rawPhone)
                ? Customer::normalizeYemeniPhone((string) $rawPhone)
                : $rawPhone;
        }

        if (array_key_exists('address', $normalized) && is_string($normalized['address'])) {
            $trimmedAddress = trim($normalized['address']);
            $normalized['address'] = $trimmedAddress !== '' ? $trimmedAddress : null;
        }

        $formRequest = new StoreCustomerRequest;
        $formRequest->replace($normalized);

        $validator = Validator::make($normalized, $formRequest->rules(), $formRequest->messages());
        if ($validator->fails()) {
            $errors = $validator->errors()->toArray();
            $message = $validator->errors()->first() ?: 'بيانات البقالة غير صالحة.';

            return $this->failedItem($clientUuid, $message, $errors);
        }

        try {
            $result = $this->customerService->createOrGet($distributor, $validator->validated());
        } catch (DomainValidationException $e) {
            return $this->failedItem($clientUuid, $e->domainMessage, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return $this->failedItem($clientUuid, $e->getMessage() ?: 'غير مصرح بتنفيذ العملية.', ['customer' => [$e->getMessage()]]);
        } catch (Throwable) {
            return $this->failedItem($clientUuid, 'حدث خطأ أثناء مزامنة بيانات البقالة.', ['customer' => ['حدث خطأ أثناء مزامنة بيانات البقالة.']]);
        }

        $customer = $result['customer'];
        $status = $result['created'] ? 'synced' : 'duplicate';
        $customerUuidToId[strtolower($customer->client_uuid)] = (int) $customer->id;

        return [
            'client_uuid' => $customer->client_uuid,
            'status' => $status,
            'server_id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'phone_local' => Customer::formatLocalPhone($customer->phone),
        ];
    }

    /**
     * @param  array<string, int>  $customerUuidToId
     * @return array<string, mixed>
     */
    private function processCustomerUpdateItem(User $distributor, mixed $rawItem, array &$customerUuidToId): array
    {
        if (! is_array($rawItem)) {
            $failed = $this->failedItem(null, 'صيغة بيانات تعديل البقالة غير صالحة.', ['customer_update' => ['صيغة بيانات تعديل البقالة غير صالحة.']]);
            $failed['update_uuid'] = null;

            return $failed;
        }

        $updateUuid = $this->extractUuid($rawItem['update_uuid'] ?? $rawItem['client_uuid'] ?? null);
        if ($updateUuid === null || ! Str::isUuid($updateUuid)) {
            $failed = $this->failedItem($updateUuid, 'صيغة معرف التعديل (update_uuid) غير صحيحة.', ['update_uuid' => ['صيغة معرف التعديل (update_uuid) غير صحيحة.']]);
            $failed['update_uuid'] = $updateUuid;

            return $failed;
        }

        $resolvedCustomerId = $this->resolveCustomerId($rawItem, $customerUuidToId);
        if ($resolvedCustomerId === false || $resolvedCustomerId === null) {
            $failed = $this->failedItem(
                $updateUuid,
                'تعذر العثور على البقالة المطلوبة للتعديل.',
                ['customer_id' => ['تعذر العثور على البقالة المطلوبة للتعديل.']]
            );
            $failed['update_uuid'] = $updateUuid;

            return $failed;
        }

        $customer = Customer::query()
            ->where('is_active', true)
            ->find($resolvedCustomerId);

        if ($customer === null) {
            $failed = $this->failedItem(
                $updateUuid,
                'البقالة المطلوبة للتعديل غير موجودة أو غير نشطة.',
                ['customer_id' => ['البقالة المطلوبة للتعديل غير موجودة أو غير نشطة.']]
            );
            $failed['update_uuid'] = $updateUuid;

            return $failed;
        }

        $normalized = $rawItem;

        if (isset($normalized['name']) && is_string($normalized['name'])) {
            $normalized['name'] = trim($normalized['name']);
        }

        if (array_key_exists('phone', $normalized)) {
            $rawPhone = $normalized['phone'];
            $normalized['phone'] = is_string($rawPhone) || is_numeric($rawPhone)
                ? Customer::normalizeYemeniPhone((string) $rawPhone)
                : $rawPhone;
        }

        if (array_key_exists('address', $normalized) && is_string($normalized['address'])) {
            $trimmedAddress = trim($normalized['address']);
            $normalized['address'] = $trimmedAddress !== '' ? $trimmedAddress : null;
        }

        $validator = Validator::make(
            $normalized,
            UpdateCustomerRequest::rulesFor((int) $customer->id),
            UpdateCustomerRequest::validationMessages()
        );

        if ($validator->fails()) {
            $errors = $validator->errors()->toArray();
            $message = isset($errors['phone'][0]) && count($errors) === 1
                ? $errors['phone'][0]
                : ($validator->errors()->first() ?: 'بيانات تعديل البقالة غير صالحة.');

            $failed = $this->failedItem($updateUuid, $message, $errors);
            $failed['update_uuid'] = $updateUuid;

            return $failed;
        }

        try {
            $updatedCustomer = $this->customerService->update($distributor, $customer, $validator->validated());
        } catch (DomainValidationException $e) {
            $failed = $this->failedItem($updateUuid, $e->domainMessage, $e->errors());
            $failed['update_uuid'] = $updateUuid;

            return $failed;
        } catch (HttpExceptionInterface $e) {
            $failed = $this->failedItem(
                $updateUuid,
                $e->getMessage() ?: 'غير مصرح بتنفيذ العملية.',
                ['customer_update' => [$e->getMessage()]]
            );
            $failed['update_uuid'] = $updateUuid;

            return $failed;
        } catch (Throwable) {
            $failed = $this->failedItem(
                $updateUuid,
                'حدث خطأ أثناء مزامنة تعديل بيانات البقالة.',
                ['customer_update' => ['حدث خطأ أثناء مزامنة تعديل بيانات البقالة.']]
            );
            $failed['update_uuid'] = $updateUuid;

            return $failed;
        }

        return [
            'update_uuid' => $updateUuid,
            'client_uuid' => $updateUuid,
            'status' => 'synced',
            'server_id' => $updatedCustomer->id,
            'name' => $updatedCustomer->name,
            'phone' => $updatedCustomer->phone,
            'phone_local' => Customer::formatLocalPhone($updatedCustomer->phone),
            'region_id' => $updatedCustomer->region_id,
            'address' => $updatedCustomer->address,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function processCustodyItem(User $distributor, mixed $rawItem): array
    {
        if (! is_array($rawItem)) {
            return $this->failedItem(null, 'صيغة بيانات العهدة غير صالحة.', ['custody' => ['صيغة بيانات العهدة غير صالحة.']]);
        }

        $clientUuid = $this->extractUuid($rawItem['client_uuid'] ?? null);
        $normalized = $rawItem;

        if ($clientUuid !== null) {
            $normalized['client_uuid'] = $clientUuid;
        }

        if (isset($normalized['paper_invoice_number']) && is_string($normalized['paper_invoice_number'])) {
            $normalized['paper_invoice_number'] = Custody::normalizePaperInvoiceNumber($normalized['paper_invoice_number']);
        }

        if (isset($normalized['currency_code']) && is_string($normalized['currency_code'])) {
            $trimmedCurrency = strtoupper(trim($normalized['currency_code']));
            $normalized['currency_code'] = $trimmedCurrency !== '' ? $trimmedCurrency : null;
        }

        if (isset($normalized['items']) && is_string($normalized['items'])) {
            $decoded = json_decode($normalized['items'], true);
            if (is_array($decoded)) {
                $normalized['items'] = $decoded;
            }
        }

        if (isset($normalized['items']) && is_array($normalized['items'])) {
            foreach ($normalized['items'] as $idx => $line) {
                if (! is_array($line)) {
                    continue;
                }
                if (! array_key_exists('cartons_qty', $line) || $line['cartons_qty'] === null || $line['cartons_qty'] === '') {
                    $normalized['items'][$idx]['cartons_qty'] = 0;
                }
                if (! array_key_exists('small_units_qty', $line) || $line['small_units_qty'] === null || $line['small_units_qty'] === '') {
                    $normalized['items'][$idx]['small_units_qty'] = 0;
                }
            }
        }

        if (empty($normalized['device_created_at'])) {
            $normalized['device_created_at'] = now('Asia/Aden')->toIso8601String();
        }

        $formRequest = new StoreCustodyRequest;
        $formRequest->replace($normalized);

        $validator = Validator::make($normalized, $formRequest->rules(), $formRequest->messages());
        foreach ($formRequest->after() as $afterCallback) {
            $validator->after($afterCallback);
        }

        if ($validator->fails()) {
            $errors = $validator->errors()->toArray();
            $message = isset($errors['paper_invoice_number'][0]) && count($errors) === 1
                ? $errors['paper_invoice_number'][0]
                : ($validator->errors()->first() ?: 'بيانات العهدة غير صالحة.');

            return $this->failedItem($clientUuid, $message, $errors);
        }

        try {
            $serviceResult = $this->custodyService->receiveCustody($distributor, $validator->validated(), null);
        } catch (DomainValidationException $e) {
            return $this->failedItem($clientUuid, $e->domainMessage, $e->errors());
        } catch (Throwable) {
            return $this->failedItem($clientUuid, 'حدث خطأ أثناء مزامنة العهدة.', ['custody' => ['حدث خطأ أثناء مزامنة العهدة.']]);
        }

        if (! $serviceResult['success']) {
            $errors = $serviceResult['validation_errors'] ?? ['custody' => [$serviceResult['message']]];

            return $this->failedItem($clientUuid, $serviceResult['message'], $errors);
        }

        /** @var Custody $custody */
        $custody = $serviceResult['resource']->resource;
        $status = ((int) $serviceResult['status'] === 201) ? 'synced' : 'duplicate';

        return [
            'client_uuid' => $custody->client_uuid,
            'status' => $status,
            'server_id' => $custody->id,
            'currency_code' => (string) ($custody->currency_code ?: 'SAR'),
            'paper_invoice_number' => $custody->paper_invoice_number,
            'is_matched' => (bool) $custody->is_matched,
        ];
    }

    /**
     * @param  array<string, int>  $customerUuidToId
     * @param  array<string, int>  $invoiceUuidToId
     * @param  array<string, int>  $paymentUuidToId
     * @param  array<string, bool>  $duplicateInvoiceUuids
     * @return array<string, mixed>
     */
    private function processInvoiceItem(
        User $distributor,
        mixed $rawItem,
        array &$customerUuidToId,
        array &$invoiceUuidToId,
        array &$paymentUuidToId,
        array &$duplicateInvoiceUuids,
    ): array {
        if (! is_array($rawItem)) {
            return $this->failedItem(null, 'صيغة بيانات الفاتورة غير صالحة.', ['invoice' => ['صيغة بيانات الفاتورة غير صالحة.']]);
        }

        $clientUuid = $this->extractUuid($rawItem['client_uuid'] ?? null);
        $normalized = $rawItem;

        if ($clientUuid !== null) {
            $normalized['client_uuid'] = $clientUuid;
        }

        // Resolve offline customer_client_uuid -> customer_id when customer_id is absent or an offline placeholder
        $resolvedCustomerId = $this->resolveCustomerId($normalized, $customerUuidToId);
        if ($resolvedCustomerId === false) {
            return $this->failedItem(
                $clientUuid,
                'تعذر العثور على البقالة المرتبطة بهذه العملية.',
                ['customer_client_uuid' => ['تعذر العثور على البقالة المرتبطة بهذه العملية.']]
            );
        }
        if (is_int($resolvedCustomerId)) {
            $normalized['customer_id'] = $resolvedCustomerId;
        }

        if (isset($normalized['currency_code']) && is_string($normalized['currency_code'])) {
            $trimmedCode = strtoupper(trim($normalized['currency_code']));
            $normalized['currency_code'] = $trimmedCode !== '' ? $trimmedCode : 'YER';
        }

        if (array_key_exists('is_full_settlement', $normalized)) {
            $normalized['is_full_settlement'] = filter_var(
                $normalized['is_full_settlement'],
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            ) ?? $normalized['is_full_settlement'];
        }

        if (isset($normalized['payments_by_currency']) && is_array($normalized['payments_by_currency'])) {
            $normMap = [];
            foreach ($normalized['payments_by_currency'] as $code => $entry) {
                $upperCode = strtoupper(trim((string) $code));
                if (is_array($entry)) {
                    $paidAmt = $entry['paid_amount'] ?? $entry['amount'] ?? 0;
                    $rawCurr = $entry['paid_currency_code'] ?? $entry['currency_code'] ?? $upperCode;
                    $cleanCurr = strtoupper(trim((string) $rawCurr));
                    $entry['paid_amount'] = $paidAmt !== '' ? $paidAmt : 0;
                    $entry['paid_currency_code'] = $cleanCurr !== '' ? $cleanCurr : $upperCode;
                    $entry['currency_code'] = $entry['paid_currency_code'];
                    if (array_key_exists('is_full_settlement', $entry)) {
                        $entry['is_full_settlement'] = filter_var(
                            $entry['is_full_settlement'],
                            FILTER_VALIDATE_BOOLEAN,
                            FILTER_NULL_ON_FAILURE
                        ) ?? $entry['is_full_settlement'];
                    }
                    $normMap[$upperCode] = $entry;
                } else {
                    $normMap[$upperCode] = [
                        'paid_amount' => $entry !== '' && $entry !== null ? $entry : 0,
                        'paid_currency_code' => $upperCode,
                        'currency_code' => $upperCode,
                    ];
                }
            }
            $normalized['payments_by_currency'] = $normMap;
        }

        if (isset($normalized['invoice_numbers_by_currency']) && is_array($normalized['invoice_numbers_by_currency'])) {
            $normInvNums = [];
            foreach ($normalized['invoice_numbers_by_currency'] as $currKey => $numVal) {
                $upperCurr = strtoupper(trim((string) $currKey));
                if ($upperCurr !== '' && is_string($numVal)) {
                    $normInvNums[$upperCurr] = trim($numVal);
                }
            }
            $normalized['invoice_numbers_by_currency'] = $normInvNums;
        }

        if (isset($normalized['items']) && is_array($normalized['items'])) {
            foreach ($normalized['items'] as $idx => $line) {
                if (! is_array($line)) {
                    continue;
                }
                $normalized['items'][$idx]['cartons_qty'] = isset($line['cartons_qty']) && $line['cartons_qty'] !== ''
                    ? $line['cartons_qty']
                    : 0;
                $normalized['items'][$idx]['small_units_qty'] = isset($line['small_units_qty']) && $line['small_units_qty'] !== ''
                    ? $line['small_units_qty']
                    : 0;

                if (array_key_exists('apply_clearance', $line)) {
                    $normalized['items'][$idx]['apply_clearance'] = filter_var(
                        $line['apply_clearance'],
                        FILTER_VALIDATE_BOOLEAN,
                        FILTER_NULL_ON_FAILURE
                    ) ?? $line['apply_clearance'];
                } elseif (array_key_exists('use_clearance_price', $line)) {
                    $normalized['items'][$idx]['apply_clearance'] = filter_var(
                        $line['use_clearance_price'],
                        FILTER_VALIDATE_BOOLEAN,
                        FILTER_NULL_ON_FAILURE
                    ) ?? $line['use_clearance_price'];
                } elseif (array_key_exists('is_clearance', $line)) {
                    $normalized['items'][$idx]['apply_clearance'] = filter_var(
                        $line['is_clearance'],
                        FILTER_VALIDATE_BOOLEAN,
                        FILTER_NULL_ON_FAILURE
                    ) ?? $line['is_clearance'];
                }
            }
        }

        $formRequest = new StoreInvoiceRequest;
        $formRequest->replace($normalized);

        $validator = Validator::make($normalized, $formRequest->rules(), $formRequest->messages());
        $formRequest->withValidator($validator);

        if ($validator->fails()) {
            $errors = $validator->errors()->toArray();
            $message = $validator->errors()->first() ?: 'بيانات الفاتورة غير صالحة.';

            return $this->failedItem($clientUuid, $message, $errors);
        }

        try {
            $result = $this->invoiceService->createOrGet($distributor, $validator->validated());
        } catch (DomainValidationException $e) {
            return $this->failedItem($clientUuid, $e->domainMessage, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return $this->failedItem($clientUuid, $e->getMessage() ?: 'غير مصرح بتنفيذ العملية.', ['invoice' => [$e->getMessage()]]);
        } catch (Throwable) {
            return $this->failedItem($clientUuid, 'حدث خطأ أثناء مزامنة الفاتورة.', ['invoice' => ['حدث خطأ أثناء مزامنة الفاتورة.']]);
        }

        $invoice = $result['invoice'];
        $invoicesList = $result['invoices'] ?? [$invoice];
        $isSplit = (bool) ($result['is_split'] ?? false);
        $status = $result['created'] ? 'synced' : 'duplicate';

        if ($clientUuid !== null) {
            $invoiceUuidToId[strtolower($clientUuid)] = (int) $invoice->id;
            if ($status === 'duplicate') {
                $duplicateInvoiceUuids[strtolower($clientUuid)] = true;
            }
        }

        foreach ($invoicesList as $createdInv) {
            $invLowerUuid = strtolower($createdInv->client_uuid);
            $invoiceUuidToId[$invLowerUuid] = (int) $createdInv->id;
            if ($status === 'duplicate') {
                $duplicateInvoiceUuids[$invLowerUuid] = true;
            }

            foreach ($createdInv->payments as $linkedPayment) {
                $payLowerUuid = strtolower($linkedPayment->client_uuid);
                $paymentUuidToId[$payLowerUuid] = (int) $linkedPayment->id;
                if ($status === 'duplicate') {
                    $duplicatePaymentUuids[$payLowerUuid] = true;
                }
            }
        }

        $responseRow = [
            'client_uuid' => $isSplit ? ($result['checkout_group_uuid'] ?? $clientUuid ?? $invoice->client_uuid) : $invoice->client_uuid,
            'status' => $status,
            'server_id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'offline_reference' => $invoice->offline_reference,
            'payment_type' => $invoice->payment_type,
            'grand_total_original' => $invoice->grand_total_original,
            'grand_total_base' => $invoice->grand_total_base,
            'paid_amount_base' => $invoice->paid_amount_base,
            'remaining_credit_base' => $invoice->remaining_credit_base,
        ];

        if ($isSplit) {
            $responseRow['is_split'] = true;
            $responseRow['checkout_group_uuid'] = $result['checkout_group_uuid'];
            $responseRow['invoices_count'] = count($invoicesList);
            $responseRow['invoices'] = array_map(static fn (Invoice $inv): array => [
                'server_id' => $inv->id,
                'client_uuid' => $inv->client_uuid,
                'invoice_number' => $inv->invoice_number,
                'offline_reference' => $inv->offline_reference,
                'currency_code' => $inv->currency_code,
                'customer_account_id' => $inv->customer_account_id,
                'payment_type' => $inv->payment_type,
                'grand_total_original' => $inv->grand_total_original,
                'grand_total_base' => $inv->grand_total_base,
                'paid_amount_original' => $inv->paid_amount_original,
                'paid_amount_base' => $inv->paid_amount_base,
                'remaining_credit_base' => $inv->remaining_credit_base,
            ], $invoicesList);
        }

        return $responseRow;
    }

    /**
     * @param  array<string, int>  $customerUuidToId
     * @param  array<string, int>  $invoiceUuidToId
     * @param  array<string, int>  $paymentUuidToId
     * @param  array<string, bool>  $duplicatePaymentUuids
     * @return array<string, mixed>
     */
    private function processPaymentItem(
        User $distributor,
        mixed $rawItem,
        array &$customerUuidToId,
        array &$invoiceUuidToId,
        array &$paymentUuidToId,
        array &$duplicatePaymentUuids,
    ): array {
        if (! is_array($rawItem)) {
            return $this->failedItem(null, 'صيغة بيانات سند القبض غير صالحة.', ['payment' => ['صيغة بيانات سند القبض غير صالحة.']]);
        }

        $clientUuid = $this->extractUuid($rawItem['client_uuid'] ?? null);
        $normalized = $rawItem;

        if ($clientUuid !== null) {
            $normalized['client_uuid'] = $clientUuid;
        }

        // Resolve customer_client_uuid -> customer_id
        $resolvedCustomerId = $this->resolveCustomerId($normalized, $customerUuidToId);
        if ($resolvedCustomerId === false) {
            return $this->failedItem(
                $clientUuid,
                'تعذر العثور على البقالة المرتبطة بهذه العملية.',
                ['customer_client_uuid' => ['تعذر العثور على البقالة المرتبطة بهذه العملية.']]
            );
        }
        if (is_int($resolvedCustomerId)) {
            $normalized['customer_id'] = $resolvedCustomerId;
        }

        // Resolve optional invoice_client_uuid -> invoice_id
        $resolvedInvoiceId = $this->resolveInvoiceId($normalized, $invoiceUuidToId);
        if ($resolvedInvoiceId === false) {
            return $this->failedItem(
                $clientUuid,
                'تعذر العثور على الفاتورة المرتبطة بسند القبض هذا.',
                ['invoice_client_uuid' => ['تعذر العثور على الفاتورة المرتبطة بسند القبض هذا.']]
            );
        }
        if (is_int($resolvedInvoiceId)) {
            $normalized['invoice_id'] = $resolvedInvoiceId;
        }

        $rawPaidCurrency = $normalized['paid_currency_code'] ?? $normalized['currency_code'] ?? null;
        if (is_string($rawPaidCurrency)) {
            $trimmedCode = strtoupper(trim($rawPaidCurrency));
            $effective = $trimmedCode !== '' ? $trimmedCode : 'YER';
            $normalized['currency_code'] = $effective;
            $normalized['paid_currency_code'] = $effective;
        }

        if (isset($normalized['account_currency_code']) && is_string($normalized['account_currency_code'])) {
            $trimmedAcc = strtoupper(trim($normalized['account_currency_code']));
            $normalized['account_currency_code'] = $trimmedAcc !== '' ? $trimmedAcc : null;
        }

        if (! array_key_exists('amount', $normalized) && array_key_exists('paid_amount', $normalized)) {
            $normalized['amount'] = $normalized['paid_amount'];
        } elseif (array_key_exists('amount', $normalized) && ! array_key_exists('paid_amount', $normalized)) {
            $normalized['paid_amount'] = $normalized['amount'];
        }

        if (array_key_exists('is_full_settlement', $normalized)) {
            $normalized['is_full_settlement'] = filter_var(
                $normalized['is_full_settlement'],
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            ) ?? $normalized['is_full_settlement'];
        }

        $formRequest = new StorePaymentRequest;
        $formRequest->replace($normalized);

        $validator = Validator::make($normalized, $formRequest->rules(), $formRequest->messages());
        if ($validator->fails()) {
            $errors = $validator->errors()->toArray();
            $message = $validator->errors()->first() ?: 'بيانات سند القبض غير صالحة.';

            return $this->failedItem($clientUuid, $message, $errors);
        }

        try {
            $result = $this->paymentService->createOrGet($distributor, $validator->validated());
        } catch (DomainValidationException $e) {
            return $this->failedItem($clientUuid, $e->domainMessage, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return $this->failedItem($clientUuid, $e->getMessage() ?: 'غير مصرح بتنفيذ العملية.', ['payment' => [$e->getMessage()]]);
        } catch (Throwable) {
            return $this->failedItem($clientUuid, 'حدث خطأ أثناء مزامنة سند القبض.', ['payment' => ['حدث خطأ أثناء مزامنة سند القبض.']]);
        }

        $payment = $result['payment'];
        $lowerUuid = strtolower($payment->client_uuid);
        $paymentUuidToId[$lowerUuid] = (int) $payment->id;

        $status = $result['created'] ? 'synced' : 'duplicate';
        if ($status === 'duplicate') {
            $duplicatePaymentUuids[$lowerUuid] = true;
        }

        return [
            'client_uuid' => $payment->client_uuid,
            'status' => $status,
            'server_id' => $payment->id,
            'receipt_number' => $payment->receipt_number,
            'offline_reference' => $payment->offline_reference,
            'customer_account_id' => $payment->customer_account_id,
            'currency_code' => $payment->currency_code,
            'paid_currency_code' => $payment->paid_currency_code ?: $payment->currency_code,
            'paid_amount' => $payment->paid_amount ?? $payment->amount_original,
            'amount_original' => $payment->amount_original,
            'amount_base' => $payment->amount_base,
            'account_amount' => $payment->account_amount ?? $payment->amount_base,
        ];
    }

    /**
     * @param  array<string, int>  $invoiceUuidToId
     * @return array<string, mixed>
     */
    private function processReturnItem(
        User $distributor,
        mixed $rawItem,
        array &$invoiceUuidToId,
    ): array {
        if (! is_array($rawItem)) {
            return $this->failedItem(null, 'صيغة بيانات مرتجع المبيعات غير صالحة.', ['return' => ['صيغة بيانات مرتجع المبيعات غير صالحة.']]);
        }

        $clientUuid = $this->extractUuid($rawItem['client_uuid'] ?? null);
        $normalized = $rawItem;

        if ($clientUuid !== null) {
            $normalized['client_uuid'] = $clientUuid;
        }

        $resolvedInvoiceId = $this->resolveInvoiceId($normalized, $invoiceUuidToId);
        if ($resolvedInvoiceId === false) {
            return $this->failedItem(
                $clientUuid,
                'تعذر العثور على الفاتورة المرتبطة بهذا المرتجع.',
                ['invoice_client_uuid' => ['تعذر العثور على الفاتورة المرتبطة بهذا المرتجع.']]
            );
        }
        if (is_int($resolvedInvoiceId)) {
            $normalized['invoice_id'] = $resolvedInvoiceId;
        }

        if (isset($normalized['settlement_type']) && is_string($normalized['settlement_type'])) {
            $normalized['settlement_type'] = strtolower(trim($normalized['settlement_type']));
        }

        if (! isset($normalized['notes']) && isset($normalized['note']) && is_string($normalized['note'])) {
            $trimmedNote = trim($normalized['note']);
            $normalized['notes'] = $trimmedNote !== '' ? $trimmedNote : null;
        }

        if (isset($normalized['items']) && is_array($normalized['items'])) {
            foreach ($normalized['items'] as $idx => $line) {
                if (! is_array($line)) {
                    continue;
                }
                $normalized['items'][$idx]['cartons_qty'] = isset($line['cartons_qty']) && $line['cartons_qty'] !== ''
                    ? $line['cartons_qty']
                    : 0;
                $normalized['items'][$idx]['small_units_qty'] = isset($line['small_units_qty']) && $line['small_units_qty'] !== ''
                    ? $line['small_units_qty']
                    : 0;
            }
        }

        $formRequest = new StoreSalesReturnRequest;
        $formRequest->replace($normalized);

        $validator = Validator::make($normalized, $formRequest->rules(), $formRequest->messages());
        $formRequest->withValidator($validator);

        if ($validator->fails()) {
            $errors = $validator->errors()->toArray();
            $message = $validator->errors()->first() ?: 'بيانات مرتجع المبيعات غير صالحة.';

            return $this->failedItem($clientUuid, $message, $errors);
        }

        try {
            $result = $this->salesReturnService->createOrGet($distributor, $validator->validated());
        } catch (DomainValidationException $e) {
            return $this->failedItem($clientUuid, $e->domainMessage, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return $this->failedItem($clientUuid, $e->getMessage() ?: 'غير مصرح بتنفيذ العملية.', ['return' => [$e->getMessage()]]);
        } catch (Throwable) {
            return $this->failedItem($clientUuid, 'حدث خطأ أثناء مزامنة مرتجع المبيعات.', ['return' => ['حدث خطأ أثناء مزامنة مرتجع المبيعات.']]);
        }

        $salesReturn = $result['return'];
        $status = $result['created'] ? 'synced' : 'duplicate';

        return [
            'client_uuid' => (string) $salesReturn->client_uuid,
            'status' => $status,
            'id' => (int) $salesReturn->id,
            'server_id' => (int) $salesReturn->id,
            'return_number' => (string) $salesReturn->return_number,
            'offline_reference' => $salesReturn->offline_reference !== null ? (string) $salesReturn->offline_reference : null,
            'invoice_id' => (int) $salesReturn->invoice_id,
            'cycle_id' => (int) $salesReturn->cycle_id,
            'settlement_type' => (string) $salesReturn->settlement_type,
            'currency_code' => strtoupper(trim((string) ($salesReturn->currency_code ?: 'SAR'))),
            'total_amount' => number_format((float) $salesReturn->total_amount, 2, '.', ''),
            'total_amount_base' => number_format((float) $salesReturn->total_amount_base, 2, '.', ''),
        ];
    }

    /**
     * @param  array<string, int>  $invoiceUuidToId
     * @param  array<string, int>  $paymentUuidToId
     * @param  array<string, bool>  $duplicateInvoiceUuids
     * @param  array<string, bool>  $duplicatePaymentUuids
     * @return array<string, mixed>
     */
    private function processPrintItem(
        User $distributor,
        mixed $rawItem,
        array &$invoiceUuidToId,
        array &$paymentUuidToId,
        array $duplicateInvoiceUuids,
        array $duplicatePaymentUuids,
    ): array {
        if (! is_array($rawItem)) {
            return $this->failedItem(null, 'صيغة حدث الطباعة غير صالحة.', ['print' => ['صيغة حدث الطباعة غير صالحة.']]);
        }

        $clientUuid = $this->extractUuid($rawItem['client_uuid'] ?? null);
        $normalized = $rawItem;
        if ($clientUuid !== null) {
            $normalized['client_uuid'] = $clientUuid;
        }

        $validator = Validator::make(
            $normalized,
            [
                'entity_type' => ['required', 'string', 'in:invoice,payment'],
                'client_uuid' => ['required_without:server_id', 'nullable', 'uuid'],
                'server_id' => ['required_without:client_uuid', 'nullable', 'integer', 'min:1'],
                'prints_count' => ['nullable', 'integer', 'min:1', 'max:20'],
                'count' => ['nullable', 'integer', 'min:1', 'max:20'],
            ],
            [
                'entity_type.required' => 'نوع السجل المراد تسجيل طباعته مطلوب (invoice أو payment).',
                'entity_type.in' => 'نوع السجل للطباعة يجب أن يكون invoice أو payment.',
                'client_uuid.required_without' => 'يجب تحديد client_uuid أو server_id لتسجيل الطباعة.',
                'client_uuid.uuid' => 'صيغة client_uuid لحدث الطباعة غير صحيحة.',
                'server_id.integer' => 'معرف السجل server_id غير صالح.',
                'prints_count.max' => 'عدد مرات الطباعة في الدفعة الواحدة يجب ألا يتجاوز 20 مرة.',
                'count.max' => 'عدد مرات الطباعة في الدفعة الواحدة يجب ألا يتجاوز 20 مرة.',
            ]
        );

        if ($validator->fails()) {
            return $this->failedItem(
                $clientUuid,
                $validator->errors()->first() ?: 'بيانات حدث الطباعة غير صالحة.',
                $validator->errors()->toArray()
            );
        }

        $entityType = (string) $normalized['entity_type'];
        $printsCount = (int) ($normalized['prints_count'] ?? $normalized['count'] ?? 1);
        $serverId = isset($normalized['server_id']) ? (int) $normalized['server_id'] : null;

        if ($entityType === 'invoice') {
            $resolvedId = $serverId ?? ($clientUuid !== null ? ($invoiceUuidToId[$clientUuid] ?? null) : null);

            $invoice = $resolvedId !== null
                ? Invoice::query()->where('distributor_id', $distributor->id)->find($resolvedId)
                : ($clientUuid !== null
                    ? Invoice::query()->where('distributor_id', $distributor->id)->where('client_uuid', $clientUuid)->first()
                    : null);

            if ($invoice === null) {
                return $this->failedItem(
                    $clientUuid,
                    'تعذر العثور على الفاتورة المطلوبة لتسجيل الطباعة.',
                    ['client_uuid' => ['تعذر العثور على الفاتورة المطلوبة لتسجيل الطباعة.']]
                );
            }

            $lowerInvUuid = strtolower($invoice->client_uuid);
            $invoiceUuidToId[$lowerInvUuid] = (int) $invoice->id;

            // Idempotent replay protection when the entire offline batch containing this invoice is re-sent
            if (isset($duplicateInvoiceUuids[$lowerInvUuid]) && (int) $invoice->print_count >= $printsCount) {
                return [
                    'entity_type' => 'invoice',
                    'client_uuid' => $invoice->client_uuid,
                    'status' => 'duplicate',
                    'server_id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'print_count' => (int) $invoice->print_count,
                ];
            }

            try {
                for ($i = 0; $i < $printsCount; $i++) {
                    $invoice = $this->invoiceService->recordPrint($distributor, $invoice);
                }
            } catch (Throwable) {
                return $this->failedItem($clientUuid, 'حدث خطأ أثناء تسجيل طباعة الفاتورة.', ['print' => ['حدث خطأ أثناء تسجيل طباعة الفاتورة.']]);
            }

            return [
                'entity_type' => 'invoice',
                'client_uuid' => $invoice->client_uuid,
                'status' => 'synced',
                'server_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'print_count' => (int) $invoice->print_count,
            ];
        }

        // entity_type === 'payment'
        $resolvedPaymentId = $serverId ?? ($clientUuid !== null ? ($paymentUuidToId[$clientUuid] ?? null) : null);

        $payment = $resolvedPaymentId !== null
            ? Payment::query()->where('distributor_id', $distributor->id)->find($resolvedPaymentId)
            : ($clientUuid !== null
                ? Payment::query()->where('distributor_id', $distributor->id)->where('client_uuid', $clientUuid)->first()
                : null);

        if ($payment === null) {
            return $this->failedItem(
                $clientUuid,
                'تعذر العثور على سند القبض المطلوب لتسجيل الطباعة.',
                ['client_uuid' => ['تعذر العثور على سند القبض المطلوب لتسجيل الطباعة.']]
            );
        }

        $lowerPayUuid = strtolower($payment->client_uuid);
        $paymentUuidToId[$lowerPayUuid] = (int) $payment->id;

        if (isset($duplicatePaymentUuids[$lowerPayUuid]) && (int) $payment->print_count >= $printsCount) {
            return [
                'entity_type' => 'payment',
                'client_uuid' => $payment->client_uuid,
                'status' => 'duplicate',
                'server_id' => $payment->id,
                'receipt_number' => $payment->receipt_number,
                'print_count' => (int) $payment->print_count,
            ];
        }

        try {
            for ($i = 0; $i < $printsCount; $i++) {
                $payment = $this->paymentService->recordPrint($distributor, $payment);
            }
        } catch (Throwable) {
            return $this->failedItem($clientUuid, 'حدث خطأ أثناء تسجيل طباعة سند القبض.', ['print' => ['حدث خطأ أثناء تسجيل طباعة سند القبض.']]);
        }

        return [
            'entity_type' => 'payment',
            'client_uuid' => $payment->client_uuid,
            'status' => 'synced',
            'server_id' => $payment->id,
            'receipt_number' => $payment->receipt_number,
            'print_count' => (int) $payment->print_count,
        ];
    }

    /**
     * Resolve customer_id from customer_client_uuid (or an 'offline_<uuid>' placeholder) when numeric customer_id is not present.
     * Returns int when resolved, null when numeric customer_id was already given, or false when UUID lookup failed.
     *
     * @param  array<string, mixed>  $item
     * @param  array<string, int>  $customerUuidToId
     */
    private function resolveCustomerId(array $item, array &$customerUuidToId): int|false|null
    {
        $rawCustomerId = $item['customer_id'] ?? null;
        if (is_int($rawCustomerId) || (is_string($rawCustomerId) && ctype_digit($rawCustomerId))) {
            return (int) $rawCustomerId;
        }

        $candidateUuid = $item['customer_client_uuid'] ?? null;
        if (($candidateUuid === null || $candidateUuid === '') && is_string($rawCustomerId) && str_starts_with($rawCustomerId, 'offline_')) {
            $candidateUuid = substr($rawCustomerId, strlen('offline_'));
        }

        if ($candidateUuid === null || trim((string) $candidateUuid) === '') {
            return null;
        }

        $cleanUuid = strtolower(trim((string) $candidateUuid));
        if (! Str::isUuid($cleanUuid)) {
            return false;
        }

        if (isset($customerUuidToId[$cleanUuid])) {
            return $customerUuidToId[$cleanUuid];
        }

        $dbId = Customer::query()->where('client_uuid', $cleanUuid)->value('id');
        if ($dbId !== null) {
            $customerUuidToId[$cleanUuid] = (int) $dbId;

            return (int) $dbId;
        }

        return false;
    }

    /**
     * Resolve optional invoice_id from invoice_client_uuid when numeric invoice_id is not present.
     * Returns int when resolved, null when no invoice reference was sent, or false when invoice_client_uuid could not be found.
     *
     * @param  array<string, mixed>  $item
     * @param  array<string, int>  $invoiceUuidToId
     */
    private function resolveInvoiceId(array $item, array &$invoiceUuidToId): int|false|null
    {
        $rawInvoiceId = $item['invoice_id'] ?? null;
        if (is_int($rawInvoiceId) || (is_string($rawInvoiceId) && ctype_digit($rawInvoiceId))) {
            return (int) $rawInvoiceId;
        }

        $candidateUuid = $item['invoice_client_uuid'] ?? null;
        if (($candidateUuid === null || $candidateUuid === '') && is_string($rawInvoiceId) && str_starts_with($rawInvoiceId, 'offline_')) {
            $candidateUuid = substr($rawInvoiceId, strlen('offline_'));
        }

        if ($candidateUuid === null || trim((string) $candidateUuid) === '') {
            return null;
        }

        $cleanUuid = strtolower(trim((string) $candidateUuid));
        if (! Str::isUuid($cleanUuid)) {
            return false;
        }

        $requestedCurrency = isset($item['account_currency_code']) && is_string($item['account_currency_code']) && trim($item['account_currency_code']) !== ''
            ? strtoupper(trim($item['account_currency_code']))
            : null;

        if ($requestedCurrency !== null) {
            $splitId = Invoice::query()
                ->where('checkout_group_uuid', $cleanUuid)
                ->where('currency_code', $requestedCurrency)
                ->value('id');
            if ($splitId !== null) {
                return (int) $splitId;
            }
        }

        if (isset($invoiceUuidToId[$cleanUuid])) {
            return $invoiceUuidToId[$cleanUuid];
        }

        $dbId = Invoice::query()->where('client_uuid', $cleanUuid)->value('id')
            ?? Invoice::query()->where('checkout_group_uuid', $cleanUuid)->orderBy('id')->value('id');
        if ($dbId !== null) {
            $invoiceUuidToId[$cleanUuid] = (int) $dbId;

            return (int) $dbId;
        }

        return false;
    }

    private function extractUuid(mixed $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }

        $trimmed = strtolower(trim($raw));

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * @param  array<string, list<string>>  $errors
     * @return array{client_uuid: ?string, status: string, message: string, errors: array<string, list<string>>}
     */
    private function failedItem(?string $clientUuid, string $message, array $errors): array
    {
        return [
            'client_uuid' => $clientUuid,
            'status' => 'failed',
            'message' => $message,
            'errors' => $errors,
        ];
    }
}
