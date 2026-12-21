<?php

namespace App\Services;

use App\Exceptions\DomainValidationException;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\CustomerLedgerEntry;
use App\Models\CycleCashBox;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SettlementCycle;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class PaymentService
{
    public function __construct(public CurrencyExchangeService $exchangeService) {}

    /**
     * List payments belonging to the authenticated distributor, latest first, with optional filters.
     *
     * @param  array{customer_id?: mixed, settlement_cycle_id?: mixed, invoice_id?: mixed, current_cycle_only?: mixed}  $filters
     * @return Collection<int, Payment>
     */
    public function listDistributorPayments(User $distributor, array $filters = []): Collection
    {
        $query = Payment::query()
            ->where('distributor_id', $distributor->id)
            ->with([
                'customer:id,client_uuid,name,phone,region_id,address,current_balance',
                'customerAccount:id,customer_id,currency_code,opening_balance,current_balance,is_active',
                'invoice:id,invoice_number',
                'currency:code,name_ar,symbol,is_base,exchange_rate',
            ]);

        if (isset($filters['customer_id']) && $filters['customer_id'] !== '') {
            $query->where('customer_id', (int) $filters['customer_id']);
        }

        if (isset($filters['invoice_id']) && $filters['invoice_id'] !== '') {
            $query->where('invoice_id', (int) $filters['invoice_id']);
        }

        if (isset($filters['settlement_cycle_id']) && $filters['settlement_cycle_id'] !== '') {
            $query->where('settlement_cycle_id', (int) $filters['settlement_cycle_id']);
        } elseif (isset($filters['current_cycle_only']) && filter_var($filters['current_cycle_only'], FILTER_VALIDATE_BOOLEAN)) {
            $openCycleId = SettlementCycle::query()
                ->where('distributor_id', $distributor->id)
                ->where('status', 'open')
                ->latest('opened_at')
                ->value('id');

            if ($openCycleId !== null) {
                $query->where('settlement_cycle_id', $openCycleId);
            } else {
                return new Collection;
            }
        }

        return $query
            ->orderByDesc('device_created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Idempotently create a standalone (or invoice-linked) payment receipt inside an atomic DB transaction.
     *
     * @param  array{
     *     client_uuid: string,
     *     customer_id: int|string,
     *     amount: float|int|string,
     *     currency_code?: ?string,
     *     client_exchange_rate?: float|int|string|null,
     *     invoice_id?: int|string|null,
     *     note?: ?string,
     *     notes?: ?string,
     *     receipt_number?: ?string,
     *     device_created_at?: ?string
     * }  $data
     * @return array{payment: Payment, created: bool}
     */
    public function createOrGet(User $distributor, array $data): array
    {
        $clientUuid = strtolower(trim((string) ($data['client_uuid'] ?? '')));

        if ($clientUuid === '') {
            throw DomainValidationException::withMessage('client_uuid', 'المعرف المحلي لسند القبض (client_uuid) مطلوب.');
        }

        // 1. Idempotency Check FIRST
        $existing = Payment::query()
            ->where('client_uuid', $clientUuid)
            ->with([
                'customer:id,client_uuid,name,phone,region_id,address,current_balance',
                'customerAccount:id,customer_id,currency_code,opening_balance,current_balance,is_active',
                'invoice:id,invoice_number',
                'currency:code,name_ar,symbol,is_base,exchange_rate',
            ])
            ->first();

        if ($existing !== null) {
            if ((int) $existing->distributor_id !== (int) $distributor->id) {
                throw DomainValidationException::withMessage(
                    'client_uuid',
                    'المعرف المحلي لسند القبض (client_uuid) مستخدم مسبقاً.'
                );
            }

            return [
                'payment' => $existing,
                'created' => false,
            ];
        }

        // 2. Pre-Flight Amount & Currency Validation
        $paidAmountActual = round((float) ($data['paid_amount'] ?? $data['amount'] ?? 0), 2);
        if (! is_finite($paidAmountActual) || $paidAmountActual <= 0 || $paidAmountActual > 99999999.99) {
            throw DomainValidationException::withMessage('amount', 'يجب أن يكون مبلغ سند القبض صالحاً وأكبر من صفر وضمن الحد المسموح به.');
        }

        $paidCurrencyCode = strtoupper(trim((string) ($data['paid_currency_code'] ?? $data['currency_code'] ?? 'YER')));
        if ($paidCurrencyCode === '') {
            $paidCurrencyCode = 'YER';
        }

        $paidBaseRate = round($this->exchangeService->getBaseRate($paidCurrencyCode), 4);
        $amountBase = round($paidAmountActual * $paidBaseRate, 2);

        $hasClientRate = isset($data['client_exchange_rate'])
            && $data['client_exchange_rate'] !== ''
            && is_numeric($data['client_exchange_rate']);
        $clientRate = $hasClientRate ? round((float) $data['client_exchange_rate'], 4) : null;
        $isFullSettlement = filter_var($data['is_full_settlement'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $rawNote = trim((string) ($data['note'] ?? $data['notes'] ?? ''));
        $note = $rawNote !== '' ? $rawNote : null;

        $deviceCreatedAt = $this->parseDeviceTimestamp(
            isset($data['device_created_at']) ? (string) $data['device_created_at'] : null
        );

        // 3. Atomic Transaction with Pessimistic Row Locking
        try {
            $payment = DB::transaction(function () use (
                $distributor,
                $data,
                $clientUuid,
                $paidCurrencyCode,
                $paidBaseRate,
                $clientRate,
                $paidAmountActual,
                $amountBase,
                $isFullSettlement,
                $note,
                $deviceCreatedAt
            ): Payment {
                $now = now('Asia/Aden');

                $customer = Customer::query()
                    ->where('id', (int) ($data['customer_id'] ?? 0))
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                if ($customer === null) {
                    throw DomainValidationException::withMessage(
                        'customer_id',
                        'العميل المحدد غير موجود أو غير نشط.'
                    );
                }

                if (! $distributor->canAccessRegion((int) $customer->region_id)) {
                    throw new AccessDeniedHttpException('لا تملك صلاحية الوصول أو التعامل مع بقالة خارج مناطق خط سيرك.');
                }

                $cycle = SettlementCycle::query()
                    ->where('distributor_id', $distributor->id)
                    ->where('status', 'open')
                    ->latest('opened_at')
                    ->lockForUpdate()
                    ->first();

                if ($cycle === null) {
                    throw DomainValidationException::withMessage(
                        'settlement_cycle_id',
                        'لا توجد دورة تصفية مفتوحة للموزع حالياً.'
                    );
                }

                $targetInvoice = null;
                if (! empty($data['invoice_id'])) {
                    $targetInvoice = Invoice::query()
                        ->whereKey((int) $data['invoice_id'])
                        ->lockForUpdate()
                        ->first();

                    if (
                        $targetInvoice === null
                        || (int) $targetInvoice->customer_id !== (int) $customer->id
                        || (int) $targetInvoice->distributor_id !== (int) $distributor->id
                    ) {
                        throw DomainValidationException::withMessage(
                            'invoice_id',
                            'الفاتورة المحددة غير موجودة أو لا تتبع نفس العميل والموزع.'
                        );
                    }
                }

                $this->exchangeService->syncLegacyZeroedYerAccountIfNeeded($customer);

                $account = $this->resolveAndLockTargetAccount($customer, $data, $targetInvoice);
                $accountCurrencyCode = strtoupper(trim((string) $account->currency_code));

                if ($isFullSettlement) {
                    $targetOriginal = $targetInvoice !== null
                        ? max(0.0, round((float) $targetInvoice->grand_total_original - (float) $targetInvoice->paid_amount_original, 2))
                        : round((float) $account->current_balance, 2);

                    if ($targetOriginal <= 0.009) {
                        throw DomainValidationException::withMessage(
                            'amount',
                            'لا يوجد رصيد مدين مستحق للتسوية الكاملة على هذا الحساب.'
                        );
                    }

                    if ($paidCurrencyCode === 'YER' && $accountCurrencyCode !== 'YER') {
                        $exactYer = round($targetOriginal * $this->exchangeService->getRate($accountCurrencyCode, 'YER'), 2);
                        $roundedYer = $this->exchangeService->roundYerCashHalfDown($exactYer);

                        if (abs($paidAmountActual - $roundedYer) > 0.01) {
                            throw DomainValidationException::withMessage(
                                'amount',
                                'المبلغ المدفوع باليمني لا يطابق قيمة الإغلاق الكامل بعد التدوير ('.number_format($roundedYer, 2).' ر.ي).'
                            );
                        }

                        $accountAmount = $targetOriginal;
                    } else {
                        $accountAmount = $this->exchangeService->convert($paidAmountActual, $paidCurrencyCode, $accountCurrencyCode);
                        if (abs($accountAmount - $targetOriginal) <= 0.01) {
                            $accountAmount = $targetOriginal;
                        }
                    }
                } else {
                    $accountAmount = $this->exchangeService->convert($paidAmountActual, $paidCurrencyCode, $accountCurrencyCode);
                }

                if ($targetInvoice !== null) {
                    $invoiceRemainingOriginal = max(
                        0.0,
                        round((float) $targetInvoice->grand_total_original - (float) $targetInvoice->paid_amount_original, 2)
                    );

                    if (($accountAmount - $invoiceRemainingOriginal) > 0.009) {
                        throw DomainValidationException::withMessage(
                            'amount',
                            'مبلغ السند يتجاوز الرصيد المتبقي على الفاتورة المحددة.'
                        );
                    }

                    $newPaidOrig = round((float) $targetInvoice->paid_amount_original + $accountAmount, 2);
                    $grandOrig = round((float) $targetInvoice->grand_total_original, 2);
                    $newRemainingOrig = round(max(0.0, $grandOrig - $newPaidOrig), 2);
                    if ($newRemainingOrig < 0.01) {
                        $newRemainingOrig = 0.0;
                        $newPaidOrig = $grandOrig;
                    }

                    $invoiceExchangeRate = max(0.0001, (float) $targetInvoice->exchange_rate);
                    $newPaidBase = round((float) $targetInvoice->paid_amount_base + $amountBase, 2);
                    $newRemainingBase = $newRemainingOrig <= 0.0
                        ? 0.0
                        : round($newRemainingOrig * $invoiceExchangeRate, 2);
                    $newPaymentType = $newRemainingOrig <= 0.0
                        ? 'cash'
                        : ($newPaidOrig > 0 ? 'partial' : 'credit');

                    $targetInvoice->update([
                        'paid_amount_original' => number_format($newPaidOrig, 2, '.', ''),
                        'paid_amount_base' => number_format($newPaidBase, 2, '.', ''),
                        'remaining_credit_base' => number_format($newRemainingBase, 2, '.', ''),
                        'payment_type' => $newPaymentType,
                    ]);
                }

                $storedRate = round($this->exchangeService->resolveStoredExchangeRate($paidCurrencyCode, $accountCurrencyCode), 4);
                $clientReceiptNumber = isset($data['receipt_number']) && is_string($data['receipt_number'])
                    ? $data['receipt_number']
                    : null;
                $resolvedReceiptNumber = DocumentNumberService::resolvePaymentNumber(
                    (int) $distributor->id,
                    $clientReceiptNumber,
                    $now
                );
                $receiptNumber = $resolvedReceiptNumber['number'];

                $payment = Payment::query()->create([
                    'client_uuid' => $clientUuid,
                    'receipt_number' => $receiptNumber,
                    'offline_reference' => $resolvedReceiptNumber['offline_reference'],
                    'distributor_id' => $distributor->id,
                    'customer_id' => $customer->id,
                    'customer_account_id' => $account->id,
                    'settlement_cycle_id' => $cycle->id,
                    'invoice_id' => $targetInvoice?->id,
                    'currency_code' => $paidCurrencyCode,
                    'paid_currency_code' => $paidCurrencyCode,
                    'paid_amount' => number_format($paidAmountActual, 2, '.', ''),
                    'exchange_rate' => number_format($storedRate, 4, '.', ''),
                    'amount_original' => number_format($paidAmountActual, 2, '.', ''),
                    'amount_base' => number_format($amountBase, 2, '.', ''),
                    'account_amount' => number_format($accountAmount, 2, '.', ''),
                    'note' => $note,
                    'print_count' => 0,
                    'device_created_at' => $deviceCreatedAt,
                    'synced_at' => $now,
                ]);

                $auditedServerRate = $paidCurrencyCode !== 'YER' ? $paidBaseRate : $storedRate;
                if ($clientRate !== null && abs($clientRate - $auditedServerRate) >= 0.0001) {
                    AuditLog::query()->create([
                        'user_id' => $distributor->id,
                        'action' => 'exchange_rate_mismatch',
                        'entity_type' => 'Payment',
                        'entity_id' => $payment->id,
                        'old_values' => [
                            'currency_code' => $paidCurrencyCode,
                            'client_exchange_rate' => number_format($clientRate, 4, '.', ''),
                        ],
                        'new_values' => [
                            'currency_code' => $paidCurrencyCode,
                            'server_exchange_rate' => number_format($auditedServerRate, 4, '.', ''),
                            'receipt_number' => $payment->receipt_number,
                            'amount_original' => number_format($paidAmountActual, 2, '.', ''),
                            'amount_base' => number_format($amountBase, 2, '.', ''),
                        ],
                        'is_red_flag' => true,
                        'device_created_at' => $deviceCreatedAt,
                        'created_at' => $now,
                    ]);
                }

                $newExpectedCash = round((float) $cycle->expected_cash + $amountBase, 2);
                $cycle->update([
                    'expected_cash' => number_format($newExpectedCash, 2, '.', ''),
                ]);

                // Track exact cash currency received inside CycleCashBox
                $cashBox = CycleCashBox::query()
                    ->where('settlement_cycle_id', $cycle->id)
                    ->where('currency_code', $paidCurrencyCode)
                    ->lockForUpdate()
                    ->first();

                if ($cashBox === null) {
                    CycleCashBox::query()->create([
                        'settlement_cycle_id' => $cycle->id,
                        'currency_code' => $paidCurrencyCode,
                        'expected_amount' => number_format($paidAmountActual, 2, '.', ''),
                        'delivered_amount' => '0.00',
                    ]);
                } else {
                    $cashBox->update([
                        'expected_amount' => number_format(
                            round((float) $cashBox->expected_amount + $paidAmountActual, 2),
                            2,
                            '.',
                            ''
                        ),
                    ]);
                }

                $newAccountBalance = round((float) $account->current_balance - $accountAmount, 2);
                $account->update([
                    'current_balance' => number_format($newAccountBalance, 2, '.', ''),
                ]);

                $ledgerNote = $note ?? ($paidCurrencyCode !== $accountCurrencyCode
                    ? "سند قبض #{$payment->receipt_number} (".number_format($paidAmountActual, 2)." {$paidCurrencyCode} -> ".number_format($accountAmount, 2)." {$accountCurrencyCode})"
                    : "سند قبض #{$payment->receipt_number}");

                CustomerLedgerEntry::query()->create([
                    'customer_id' => $customer->id,
                    'customer_account_id' => $account->id,
                    'distributor_id' => $distributor->id,
                    'settlement_cycle_id' => $cycle->id,
                    'entry_type' => 'payment',
                    'reference_id' => $payment->id,
                    'currency_code' => $accountCurrencyCode,
                    'exchange_rate' => number_format($storedRate, 4, '.', ''),
                    'amount_original' => number_format($paidAmountActual, 2, '.', ''),
                    'debit' => '0.00',
                    'credit' => number_format($accountAmount, 2, '.', ''),
                    'balance_after' => number_format($newAccountBalance, 2, '.', ''),
                    'note' => mb_substr($ledgerNote, 0, 250),
                    'device_created_at' => $deviceCreatedAt,
                    'created_at' => $now,
                ]);

                $this->exchangeService->syncCustomerTotalBaseBalance($customer);
                $customer->update([
                    'current_balance' => $customer->current_balance,
                    'last_transaction_at' => $now,
                ]);

                return $payment;
            });
        } catch (UniqueConstraintViolationException $e) {
            $concurrentExisting = Payment::query()
                ->where('client_uuid', $clientUuid)
                ->where('distributor_id', $distributor->id)
                ->with([
                    'customer:id,client_uuid,name,phone,region_id,address,current_balance',
                    'customerAccount:id,customer_id,currency_code,opening_balance,current_balance,is_active',
                    'invoice:id,invoice_number',
                    'currency:code,name_ar,symbol,is_base,exchange_rate',
                ])
                ->first();

            if ($concurrentExisting !== null) {
                return [
                    'payment' => $concurrentExisting,
                    'created' => false,
                ];
            }

            throw $e;
        }

        $payment->load([
            'customer:id,client_uuid,name,phone,region_id,address,current_balance',
            'customerAccount:id,customer_id,currency_code,opening_balance,current_balance,is_active',
            'invoice:id,invoice_number',
            'currency:code,name_ar,symbol,is_base,exchange_rate',
        ]);

        return [
            'payment' => $payment,
            'created' => true,
        ];
    }

    /**
     * Resolve and lock the target CustomerAccount for a payment.
     *
     * @param  array<string, mixed>  $data
     */
    private function resolveAndLockTargetAccount(Customer $customer, array $data, ?Invoice $targetInvoice = null): CustomerAccount
    {
        $requestedAccountId = isset($data['customer_account_id']) && is_numeric($data['customer_account_id'])
            ? (int) $data['customer_account_id']
            : null;
        $requestedAccountCurrency = isset($data['account_currency_code']) && trim((string) $data['account_currency_code']) !== ''
            ? strtoupper(trim((string) $data['account_currency_code']))
            : null;

        if ($targetInvoice !== null) {
            $invoiceAccount = $targetInvoice->customer_account_id !== null
                ? CustomerAccount::query()->where('customer_id', $customer->id)->whereKey($targetInvoice->customer_account_id)->lockForUpdate()->first()
                : CustomerAccount::query()->where('customer_id', $customer->id)->where('currency_code', strtoupper((string) ($targetInvoice->currency_code ?: 'YER')))->lockForUpdate()->first();

            if ($invoiceAccount === null) {
                throw DomainValidationException::withMessage('invoice_id', 'تعذر العثور على حساب العملة المرتبط بالفاتورة.');
            }

            if ($requestedAccountId !== null && (int) $invoiceAccount->id !== $requestedAccountId) {
                throw DomainValidationException::withMessage('customer_account_id', 'الحساب المحدد لا يطابق حساب الفاتورة المرتبطة.');
            }

            if ($requestedAccountCurrency !== null && strtoupper((string) $invoiceAccount->currency_code) !== $requestedAccountCurrency) {
                throw DomainValidationException::withMessage('account_currency_code', 'عملة الحساب المحددة لا تطابق عملة الفاتورة المرتبطة.');
            }

            if (! (bool) $invoiceAccount->is_active) {
                throw DomainValidationException::withMessage('customer_account_id', "حساب البقالة بعملة ({$invoiceAccount->currency_code}) معطّل حالياً.");
            }

            return $invoiceAccount;
        }

        if ($requestedAccountId !== null) {
            $account = CustomerAccount::query()
                ->where('customer_id', $customer->id)
                ->whereKey($requestedAccountId)
                ->lockForUpdate()
                ->first();

            if ($account === null) {
                throw DomainValidationException::withMessage('customer_account_id', 'حساب البقالة المحدد غير موجود أو لا يخص هذا العميل.');
            }

            if ($requestedAccountCurrency !== null && strtoupper((string) $account->currency_code) !== $requestedAccountCurrency) {
                throw DomainValidationException::withMessage('account_currency_code', 'عملة الحساب المحددة لا تطابق الحساب المختار.');
            }

            if (! (bool) $account->is_active) {
                throw DomainValidationException::withMessage('customer_account_id', "حساب البقالة بعملة ({$account->currency_code}) معطّل حالياً.");
            }

            return $account;
        }

        $targetCode = $requestedAccountCurrency ?? 'YER';

        $account = CustomerAccount::query()
            ->where('customer_id', $customer->id)
            ->where('currency_code', $targetCode)
            ->lockForUpdate()
            ->first();

        if ($account === null) {
            throw DomainValidationException::withMessage(
                'account_currency_code',
                "لا يوجد حساب مفتوح للبقالة بعملة ({$targetCode})، يرجى فتح الحساب من لوحة الإدارة أولاً."
            );
        }

        if (! (bool) $account->is_active) {
            throw DomainValidationException::withMessage('account_currency_code', "حساب البقالة بعملة ({$targetCode}) معطّل حالياً.");
        }

        return $account;
    }

    /**
     * Atomically increment payment receipt print_count and log payment_reprint when print_count > 1.
     */
    public function recordPrint(User $distributor, Payment $payment): Payment
    {
        if ((int) $payment->distributor_id !== (int) $distributor->id) {
            throw new AccessDeniedHttpException('غير مصرح لك بالوصول إلى سند القبض هذا.');
        }

        $updatedPayment = DB::transaction(function () use ($distributor, $payment): Payment {
            $now = now('Asia/Aden');

            $locked = Payment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousCount = (int) $locked->print_count;
            $newCount = $previousCount + 1;

            $locked->update([
                'print_count' => $newCount,
            ]);

            if ($newCount > 1) {
                AuditLog::query()->create([
                    'user_id' => $distributor->id,
                    'action' => 'payment_reprint',
                    'entity_type' => 'Payment',
                    'entity_id' => $locked->id,
                    'old_values' => [
                        'print_count' => $previousCount,
                    ],
                    'new_values' => [
                        'payment_id' => $locked->id,
                        'receipt_number' => $locked->receipt_number,
                        'print_count' => $newCount,
                        'distributor_id' => $distributor->id,
                        'printed_at' => $now->copy()->setTimezone('Asia/Aden')->toIso8601String(),
                    ],
                    'is_red_flag' => true,
                    'device_created_at' => $now,
                    'created_at' => $now,
                ]);
            }

            return $locked;
        });

        $updatedPayment->load([
            'customer:id,client_uuid,name,phone,region_id,address,current_balance',
            'customerAccount:id,customer_id,currency_code,opening_balance,current_balance,is_active',
            'invoice:id,invoice_number',
            'currency:code,name_ar,symbol,is_base,exchange_rate',
        ]);

        return $updatedPayment;
    }

    /**
     * Generate the next unique sequential receipt number for the given date inside an active transaction.
     */
    public static function generateNextReceiptNumber(CarbonInterface $date, ?int $distributorId = null): string
    {
        if ($distributorId !== null && $distributorId > 0) {
            $prefix = DocumentNumberService::buildPrefix(DocumentNumberService::PREFIX_PAYMENT, $distributorId, $date);

            return DocumentNumberService::generateNextForPrefix(Payment::class, 'receipt_number', $prefix, 3);
        }

        $prefix = 'PAY-'.$date->format('Ymd').'-';

        return DocumentNumberService::generateNextForPrefix(Payment::class, 'receipt_number', $prefix, 4);
    }

    private function parseDeviceTimestamp(?string $value): Carbon
    {
        if (blank($value)) {
            return now('Asia/Aden');
        }

        $trimmed = trim($value);
        $hasTimezone = (bool) preg_match('/(Z|[+-]\d{2}:?\d{2})$/i', $trimmed);

        return $hasTimezone
            ? Carbon::parse($trimmed)->setTimezone('Asia/Aden')
            : Carbon::parse($trimmed, 'Asia/Aden');
    }
}
