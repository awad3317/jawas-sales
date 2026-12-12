<?php

namespace App\Services\Admin;

use App\Exceptions\DomainValidationException;
use App\Http\Resources\Admin\AdminCustomerResource;
use App\Http\Resources\Distributor\LedgerEntryResource;
use App\Models\AdminSyncLog;
use App\Models\AuditLog;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Region;
use App\Models\User;
use App\Services\StatementService;
use App\Support\CurrencyMath;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminCustomerService
{
    public function __construct(
        public StatementService $statementService,
        public AdminTransactionService $transactionService,
    ) {}

    /**
     * List all customers across regions with optional search, region, balance_status, and active filters.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Customer>
     */
    public function listCustomers(array $filters = []): Collection
    {
        $query = Customer::query()
            ->with('region:id,name')
            ->withCount(['invoices', 'payments']);

        if (isset($filters['region_id']) && is_numeric($filters['region_id']) && (int) $filters['region_id'] > 0) {
            $query->where('region_id', (int) $filters['region_id']);
        }

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null && $filters['is_active'] !== '') {
            $isActive = filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }
        }

        $balanceStatus = isset($filters['balance_status']) ? strtolower(trim((string) $filters['balance_status'])) : '';
        if ($balanceStatus === 'debt') {
            $query->where(function ($sub): void {
                $sub->where('current_balance', '>=', '0.01')
                    ->orWhere('balance_yer', '>=', '0.01');
            });
        } elseif ($balanceStatus === 'credit') {
            $query->where(function ($sub): void {
                $sub->where('current_balance', '<=', '-0.01')
                    ->orWhere('balance_yer', '<=', '-0.01');
            });
        } elseif ($balanceStatus === 'settled') {
            $query->where('current_balance', '>', '-0.01')
                ->where('current_balance', '<', '0.01')
                ->where('balance_yer', '>', '-0.01')
                ->where('balance_yer', '<', '0.01');
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $western = $this->toWesternDigits($search);
            $escaped = addcslashes($western, '%_\\');
            $query->where(function ($sub) use ($escaped): void {
                $sub->where('name', 'like', "%{$escaped}%")
                    ->orWhere('phone', 'like', "%{$escaped}%")
                    ->orWhere('address', 'like', "%{$escaped}%");
            });
        }

        return $query
            ->orderByDesc('current_balance')
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }

    /**
     * Compute aggregate debt/credit KPIs across a filtered customer collection.
     *
     * @param  Collection<int, Customer>  $customers
     * @return array<string, mixed>
     */
    public function summarizeCustomers(Collection $customers): array
    {
        $totalDebt = 0.0;
        $indebtedCount = 0;
        $totalCredit = 0.0;
        $totalDebtYerCurrency = 0.0;
        $totalCreditYerCurrency = 0.0;

        foreach ($customers as $customer) {
            $bal = round((float) $customer->current_balance, 2);
            $balYer = round((float) ($customer->balance_yer ?? 0), 2);
            if ($bal > 0.009) {
                $totalDebt += $bal;
            } elseif ($bal < -0.009) {
                $totalCredit += abs($bal);
            }
            if ($balYer > 0.009) {
                $totalDebtYerCurrency += $balYer;
            } elseif ($balYer < -0.009) {
                $totalCreditYerCurrency += abs($balYer);
            }
            if ($bal > 0.009 || $balYer > 0.009) {
                $indebtedCount++;
            }
        }

        return [
            'total_customers' => $customers->count(),
            'indebted_customers_count' => $indebtedCount,
            'total_debt_yer' => round($totalDebt, 2),
            'total_credit_yer' => round($totalCredit, 2),
            'total_debt_yer_currency' => round($totalDebtYerCurrency, 2),
            'total_credit_yer_currency' => round($totalCreditYerCurrency, 2),
        ];
    }

    /**
     * Idempotently create a customer in any region with optional opening balance ledger reconciliation.
     *
     * @param  array<string, mixed>  $data
     * @return array{customer: Customer, created: bool}
     */
    public function create(User $admin, array $data): array
    {
        $clientUuid = isset($data['client_uuid']) && trim((string) $data['client_uuid']) !== ''
            ? strtolower(trim((string) $data['client_uuid']))
            : null;

        return DB::transaction(function () use ($admin, $data, $clientUuid): array {
            if ($clientUuid !== null) {
                $existingLog = AdminSyncLog::query()
                    ->where('client_uuid', $clientUuid)
                    ->lockForUpdate()
                    ->first();

                if ($existingLog !== null && $existingLog->entity_id !== null) {
                    $existingCustomer = Customer::query()->find($existingLog->entity_id);
                    if ($existingCustomer !== null) {
                        return [
                            'customer' => $this->loadRelations($existingCustomer),
                            'created' => false,
                        ];
                    }
                }
            }

            $region = Region::query()->find((int) ($data['region_id'] ?? 0));
            if ($region === null) {
                throw DomainValidationException::withMessage('region_id', 'المنطقة المختارة غير موجودة.');
            }

            $rawPhone = isset($data['phone']) && trim((string) $data['phone']) !== ''
                ? Customer::normalizeYemeniPhone((string) $data['phone'])
                : null;

            if ($rawPhone !== null) {
                if (preg_match('/^967\d{9}$/', $rawPhone) !== 1) {
                    throw DomainValidationException::withMessage('phone', 'رقم الهاتف يجب أن يتكون من 9 أرقام يمنية صحيحة.');
                }
                if (Customer::query()->where('phone', $rawPhone)->exists()) {
                    throw DomainValidationException::withMessage('phone', 'رقم الهاتف مسجل مسبقاً لبقالة أخرى.');
                }
            }

            $openingBalance = isset($data['opening_balance']) ? round((float) $data['opening_balance'], 2) : 0.0;
            if ($openingBalance < 0.0) {
                throw DomainValidationException::withMessage('opening_balance', 'الرصيد الافتتاحي لا يمكن أن يكون سالباً.');
            }

            $now = now('Asia/Aden');
            $deviceCreatedAt = $this->parseTimestamp($data['device_created_at'] ?? null);
            $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;
            $cleanName = trim((string) $data['name']);
            $cleanAddress = isset($data['address']) && trim((string) $data['address']) !== ''
                ? trim((string) $data['address'])
                : null;

            $customer = Customer::query()->create([
                'client_uuid' => $clientUuid ?? (string) Str::uuid(),
                'name' => $cleanName,
                'phone' => $rawPhone,
                'region_id' => $region->id,
                'address' => $cleanAddress,
                'created_by' => $admin->id,
                'credit_limit' => '0.00',
                'current_balance' => number_format($openingBalance, 2, '.', ''),
                'last_transaction_at' => $openingBalance > 0.009 ? $deviceCreatedAt : null,
                'is_active' => $isActive,
                'device_created_at' => $deviceCreatedAt,
                'synced_at' => $now,
            ]);

            if ($openingBalance > 0.009) {
                StatementService::reconcileCustomerOpeningBalance($customer, $admin->id);
            }

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'customer_created',
                'entity_type' => 'Customer',
                'entity_id' => $customer->id,
                'old_values' => null,
                'new_values' => [
                    'name' => $customer->name,
                    'phone' => $customer->phone,
                    'region_id' => $region->id,
                    'region_name' => $region->name,
                    'opening_balance' => $openingBalance,
                    'summary' => "إضافة بقالة جديدة من الإدارة: {$customer->name} ({$region->name})"
                        .($openingBalance > 0 ? ' — رصيد افتتاحي: '.number_format($openingBalance, 2).' ر.س' : ''),
                ],
                'is_red_flag' => false,
                'device_created_at' => $deviceCreatedAt,
                'created_at' => $now,
            ]);

            if ($clientUuid !== null) {
                AdminSyncLog::query()->create([
                    'client_uuid' => $clientUuid,
                    'admin_id' => $admin->id,
                    'action_type' => 'customer.create',
                    'entity_id' => $customer->id,
                    'result_payload' => ['customer_id' => $customer->id, 'name' => $customer->name],
                    'device_created_at' => $deviceCreatedAt,
                ]);
            }

            return [
                'customer' => $this->loadRelations($customer->fresh() ?? $customer),
                'created' => true,
            ];
        });
    }

    /**
     * Update customer profile/region/status without allowing arbitrary current_balance mutation.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(User $admin, Customer $customer, array $data): Customer
    {
        return DB::transaction(function () use ($admin, $customer, $data): Customer {
            /** @var Customer $locked */
            $locked = Customer::query()
                ->whereKey($customer->id)
                ->with('region:id,name')
                ->lockForUpdate()
                ->firstOrFail();

            $newRegion = Region::query()->find((int) ($data['region_id'] ?? $locked->region_id));
            if ($newRegion === null) {
                throw DomainValidationException::withMessage('region_id', 'المنطقة المختارة غير موجودة.');
            }

            $oldPhone = $locked->phone;
            $newPhone = array_key_exists('phone', $data)
                ? ($data['phone'] !== null && trim((string) $data['phone']) !== ''
                    ? Customer::normalizeYemeniPhone((string) $data['phone'])
                    : null)
                : $oldPhone;

            if ($newPhone !== null) {
                if (preg_match('/^967\d{9}$/', $newPhone) !== 1) {
                    throw DomainValidationException::withMessage('phone', 'رقم الهاتف يجب أن يتكون من 9 أرقام يمنية صحيحة.');
                }
                if ($newPhone !== $oldPhone && Customer::query()->where('phone', $newPhone)->whereKeyNot($locked->id)->exists()) {
                    throw DomainValidationException::withMessage('phone', 'رقم الهاتف مسجل مسبقاً لبقالة أخرى.');
                }
            }

            $oldValues = [
                'name' => $locked->name,
                'phone' => Customer::formatLocalPhone($oldPhone),
                'region_id' => (int) $locked->region_id,
                'region_name' => $locked->region?->name,
                'address' => $locked->address,
                'is_active' => (bool) $locked->is_active,
            ];

            $newName = trim((string) $data['name']);
            $newAddress = array_key_exists('address', $data)
                ? ($data['address'] !== null && trim((string) $data['address']) !== '' ? trim((string) $data['address']) : null)
                : $locked->address;
            $newActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : (bool) $locked->is_active;

            $locked->update([
                'name' => $newName,
                'phone' => $newPhone,
                'region_id' => $newRegion->id,
                'address' => $newAddress,
                'is_active' => $newActive,
            ]);

            $now = now('Asia/Aden');
            $deviceCreatedAt = $this->parseTimestamp($data['device_created_at'] ?? null);
            $regionChangedNote = ((int) $oldValues['region_id'] !== (int) $newRegion->id)
                ? " (تغيير المنطقة من {$oldValues['region_name']} إلى {$newRegion->name})"
                : '';

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'customer_updated',
                'entity_type' => 'Customer',
                'entity_id' => $locked->id,
                'old_values' => $oldValues,
                'new_values' => [
                    'name' => $locked->name,
                    'phone' => Customer::formatLocalPhone($locked->phone),
                    'region_id' => $newRegion->id,
                    'region_name' => $newRegion->name,
                    'address' => $locked->address,
                    'is_active' => (bool) $locked->is_active,
                    'summary' => "تعديل بيانات البقالة: {$locked->name}{$regionChangedNote}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $deviceCreatedAt,
                'created_at' => $now,
            ]);

            return $this->loadRelations($locked->fresh() ?? $locked);
        });
    }

    /**
     * Toggle active state of a customer with audit logging.
     */
    public function toggle(User $admin, Customer $customer, ?string $deviceCreatedAt = null): Customer
    {
        return DB::transaction(function () use ($admin, $customer, $deviceCreatedAt): Customer {
            /** @var Customer $locked */
            $locked = Customer::query()->whereKey($customer->id)->lockForUpdate()->firstOrFail();

            $oldActive = (bool) $locked->is_active;
            $locked->update(['is_active' => ! $oldActive]);

            $now = now('Asia/Aden');
            $statusLabel = $locked->is_active ? 'تفعيل' : 'تعطيل';

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'customer_toggled',
                'entity_type' => 'Customer',
                'entity_id' => $locked->id,
                'old_values' => ['is_active' => $oldActive],
                'new_values' => [
                    'is_active' => (bool) $locked->is_active,
                    'summary' => "{$statusLabel} بقالة: {$locked->name}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $this->parseTimestamp($deviceCreatedAt),
                'created_at' => $now,
            ]);

            return $this->loadRelations($locked->fresh() ?? $locked);
        });
    }

    /**
     * Return full lifetime customer statement across all distributors and direct office receipts.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getStatement(Customer $customer, array $filters = []): array
    {
        StatementService::reconcileCustomerOpeningBalance($customer);
        $customer->refresh();
        $customer->loadMissing(['region:id,name']);

        $now = now('Asia/Aden');

        $requestedCurrency = isset($filters['currency']) && is_string($filters['currency'])
            ? strtoupper(trim($filters['currency']))
            : 'SAR';
        if (! in_array($requestedCurrency, ['SAR', 'YER'], true)) {
            $requestedCurrency = 'SAR';
        }

        $from = (! empty($filters['from_date']) && is_string($filters['from_date']))
            ? Carbon::parse($filters['from_date'], 'Asia/Aden')->startOfDay()
            : null;
        $to = (! empty($filters['to_date']) && is_string($filters['to_date']))
            ? Carbon::parse($filters['to_date'], 'Asia/Aden')->endOfDay()
            : null;

        $computeLedgerStats = function (string $acctCurrency) use ($customer, $from, $to, $filters): array {
            $opening = 0.0;
            if ($from !== null) {
                $preSums = CustomerLedgerEntry::query()
                    ->where('customer_id', $customer->id)
                    ->where('account_currency_code', $acctCurrency)
                    ->where('created_at', '<', $from)
                    ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
                    ->first();
                $opening = round((float) ($preSums->total_debit ?? 0) - (float) ($preSums->total_credit ?? 0), 2);
            }

            $base = CustomerLedgerEntry::query()
                ->where('customer_id', $customer->id)
                ->where('account_currency_code', $acctCurrency);

            if ($from !== null) {
                $base->where('created_at', '>=', $from);
            }
            if ($to !== null) {
                $base->where('created_at', '<=', $to);
            }

            $sums = (clone $base)
                ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
                ->first();

            $debitF = round((float) ($sums->total_debit ?? 0.0), 2);
            $creditF = round((float) ($sums->total_credit ?? 0.0), 2);
            $currentF = $acctCurrency === 'YER'
                ? round((float) ($customer->balance_yer ?? 0), 2)
                : round((float) $customer->current_balance, 2);
            $closingF = $to !== null
                ? round($opening + $debitF - $creditF, 2)
                : $currentF;

            $filtered = clone $base;
            if (! empty($filters['type']) && is_string($filters['type'])) {
                $type = strtolower(trim($filters['type']));
                if (in_array($type, ['invoice', 'payment', 'adjustment', 'opening_balance'], true)) {
                    $filtered->where('entry_type', $type);
                } elseif ($type === 'debit') {
                    $filtered->where('debit', '>', 0);
                } elseif ($type === 'credit') {
                    $filtered->where('credit', '>', 0);
                }
            }

            $ordered = $filtered
                ->orderByRaw("CASE WHEN entry_type = 'opening_balance' THEN 0 ELSE 1 END ASC")
                ->orderBy('created_at')
                ->orderBy('id');

            return [
                'opening_balance' => $opening,
                'total_debit_float' => $debitF,
                'total_credit_float' => $creditF,
                'total_debit' => number_format($debitF, 2, '.', ''),
                'total_credit' => number_format($creditF, 2, '.', ''),
                'closing_balance' => $closingF,
                'current_balance' => number_format($currentF, 2, '.', ''),
                'query' => $ordered,
            ];
        };

        $activeMeta = $computeLedgerStats($requestedCurrency);
        $otherCurrency = $requestedCurrency === 'SAR' ? 'YER' : 'SAR';
        $otherMeta = $computeLedgerStats($otherCurrency);

        $perPageParam = isset($filters['per_page']) && (int) $filters['per_page'] > 0
            ? min(200, (int) $filters['per_page'])
            : null;

        if ($perPageParam !== null) {
            $paginator = $activeMeta['query']->paginate($perPageParam);
            $entries = $paginator->getCollection();
            $paginationMeta = [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ];
        } else {
            $entries = $activeMeta['query']->get();
            $totalCount = $entries->count();
            $paginationMeta = [
                'current_page' => 1,
                'per_page' => max(1, $totalCount),
                'total' => $totalCount,
                'last_page' => 1,
            ];
        }

        $otherEntries = $otherMeta['query']->get();

        $allHydrate = $entries->concat($otherEntries);
        StatementService::hydrateLedgerEntriesRelations($allHydrate);

        $actorIds = $allHydrate->pluck('distributor_id')->filter()->unique()->values();
        $actorsById = $actorIds->isNotEmpty()
            ? User::query()->whereIn('id', $actorIds)->pluck('name', 'id')
            : collect();

        $formatEntryList = static function ($collection) use ($actorsById): array {
            $out = [];
            foreach ($collection as $entry) {
                $resolved = (new LedgerEntryResource($entry))->resolve();
                $entryType = (string) ($resolved['entry_type'] ?? $entry->entry_type);
                $typeLabel = match ($entryType) {
                    'invoice' => 'فاتورة مبيعات',
                    'payment' => 'سند قبض',
                    'opening_balance' => 'رصيد افتتاحي',
                    default => 'تسوية رصيد',
                };

                $actorName = null;
                if ($entryType === 'invoice') {
                    $actorName = $entry->invoice?->distributor?->name ?? ($actorsById[$entry->distributor_id] ?? 'الموزع');
                } elseif ($entryType === 'payment') {
                    $actorName = ($entry->payment !== null && $entry->payment->distributor_id === null)
                        ? 'الإدارة (تسديد مباشر)'
                        : ($entry->payment?->distributor?->name ?? ($actorsById[$entry->distributor_id] ?? 'الإدارة'));
                } elseif ($entry->distributor_id !== null) {
                    $actorName = $actorsById[$entry->distributor_id] ?? null;
                }

                $resolved['type'] = $entryType;
                $resolved['type_label'] = $typeLabel;
                $resolved['description'] = trim((string) ($resolved['note'] ?? '')) !== ''
                    ? (string) $resolved['note']
                    : $typeLabel;
                $resolved['actor_name'] = $actorName;
                $out[] = $resolved;
            }

            return $out;
        };

        $resolvedEntries = $formatEntryList($entries);
        $otherResolvedEntries = $formatEntryList($otherEntries);

        $customerInvoices = Invoice::query()
            ->with([
                'customer:id,name,phone,region_id,address,current_balance,balance_yer',
                'customer.region:id,name',
                'distributor:id,name',
                'items.product:id,name,sku,major_unit_name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,carton_price,small_unit_price,currency_code',
            ])
            ->where('customer_id', $customer->id)
            ->orderByDesc('device_created_at')
            ->orderByDesc('id')
            ->get();

        $formattedInvoices = $customerInvoices->map(function (Invoice $invoice) use ($now): array {
            $item = $this->transactionService->formatInvoiceItem($invoice, $now);
            $item['created_at'] = $item['issued_at'];

            return $item;
        })->values()->all();

        $customerPayments = Payment::query()
            ->with([
                'customer:id,name,phone,region_id,address,current_balance,balance_yer',
                'customer.region:id,name',
                'distributor:id,name',
                'currency:code,name_ar,symbol',
                'invoice:id,invoice_number,currency_code',
            ])
            ->where('customer_id', $customer->id)
            ->orderByDesc('device_created_at')
            ->orderByDesc('id')
            ->get();

        $formattedPayments = $customerPayments->map(function (Payment $payment) use ($now): array {
            $item = $this->transactionService->formatPaymentItem($payment, $now);
            $isOffice = $payment->distributor_id === null;
            $item['collected_by_type'] = $isOffice ? 'admin' : 'distributor';
            $item['collected_by_name'] = $isOffice
                ? 'الإدارة (تسديد مباشر)'
                : ($payment->distributor?->name ?? 'موزع غير معروف');
            $item['created_at'] = $item['paid_at'];

            return $item;
        })->values()->all();

        $lifetimeBounds = CustomerLedgerEntry::query()
            ->where('customer_id', $customer->id)
            ->selectRaw('MIN(COALESCE(device_created_at, created_at)) as first_tx_at, MAX(COALESCE(device_created_at, created_at)) as last_tx_at')
            ->first();

        $firstTxAt = $lifetimeBounds?->first_tx_at
            ? Carbon::parse($lifetimeBounds->first_tx_at, 'Asia/Aden')->setTimezone('Asia/Aden')->toIso8601String()
            : null;
        $lastTxAt = $lifetimeBounds?->last_tx_at
            ? Carbon::parse($lifetimeBounds->last_tx_at, 'Asia/Aden')->setTimezone('Asia/Aden')->toIso8601String()
            : null;

        $createdAtIso = ($customer->created_at ?? $now)->copy()->setTimezone('Asia/Aden')->toIso8601String();

        $sarSummary = $requestedCurrency === 'SAR' ? $activeMeta : $otherMeta;
        $yerSummary = $requestedCurrency === 'YER' ? $activeMeta : $otherMeta;
        $sarEntriesResolved = $requestedCurrency === 'SAR' ? $resolvedEntries : $otherResolvedEntries;
        $yerEntriesResolved = $requestedCurrency === 'YER' ? $resolvedEntries : $otherResolvedEntries;

        return [
            'customer' => [
                'id' => (int) $customer->id,
                'client_uuid' => $customer->client_uuid,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'phone_local' => Customer::formatLocalPhone($customer->phone),
                'address' => $customer->address,
                'region_id' => $customer->region_id !== null ? (int) $customer->region_id : null,
                'region' => $customer->region?->name,
                'region_name' => $customer->region?->name,
                'is_active' => (bool) $customer->is_active,
                'current_balance' => $customer->current_balance,
                'balance_sar' => $customer->current_balance,
                'balance_yer' => number_format((float) ($customer->balance_yer ?? 0), 2, '.', ''),
                'credit_limit' => $customer->credit_limit,
                'created_at' => $createdAtIso,
            ],
            'summary' => [
                'currency_code' => $requestedCurrency,
                'opening_balance' => number_format($activeMeta['opening_balance'], 2, '.', ''),
                'total_debit' => $activeMeta['total_debit'],
                'total_credit' => $activeMeta['total_credit'],
                'closing_balance' => number_format($activeMeta['closing_balance'], 2, '.', ''),
                'current_balance' => $activeMeta['current_balance'],
                'entries_count' => $paginationMeta['total'],
                'invoices_count' => count($formattedInvoices),
                'payments_count' => count($formattedPayments),
                'first_transaction_at' => $firstTxAt,
                'last_transaction_at' => $lastTxAt,
            ],
            'ledgers' => [
                'SAR' => [
                    'currency_code' => 'SAR',
                    'summary' => [
                        'currency_code' => 'SAR',
                        'opening_balance' => number_format($sarSummary['opening_balance'], 2, '.', ''),
                        'total_debit' => $sarSummary['total_debit'],
                        'total_credit' => $sarSummary['total_credit'],
                        'closing_balance' => number_format($sarSummary['closing_balance'], 2, '.', ''),
                        'current_balance' => $sarSummary['current_balance'],
                        'entries_count' => count($sarEntriesResolved),
                    ],
                    'entries' => $sarEntriesResolved,
                ],
                'YER' => [
                    'currency_code' => 'YER',
                    'summary' => [
                        'currency_code' => 'YER',
                        'opening_balance' => number_format($yerSummary['opening_balance'], 2, '.', ''),
                        'total_debit' => $yerSummary['total_debit'],
                        'total_credit' => $yerSummary['total_credit'],
                        'closing_balance' => number_format($yerSummary['closing_balance'], 2, '.', ''),
                        'current_balance' => $yerSummary['current_balance'],
                        'entries_count' => count($yerEntriesResolved),
                    ],
                    'entries' => $yerEntriesResolved,
                ],
            ],
            'ledger' => $resolvedEntries,
            'entries' => $resolvedEntries,
            'invoices' => $formattedInvoices,
            'payments' => $formattedPayments,
            'pagination' => $paginationMeta,
        ];
    }

    /**
     * Record a strictly online-only direct office debt settlement (does NOT affect any distributor cycle cash).
     *
     * @param  array{amount: float|int|string, currency_code: string, notes?: ?string}  $data
     * @return array<string, mixed>
     */
    public function recordOfficePayment(User $admin, Customer $customer, array $data): array
    {
        $result = DB::transaction(function () use ($admin, $customer, $data): array {
            /** @var Customer $lockedCustomer */
            $lockedCustomer = Customer::query()
                ->whereKey($customer->id)
                ->with('region:id,name')
                ->lockForUpdate()
                ->firstOrFail();

            $currencyCode = strtoupper(trim((string) $data['currency_code']));
            /** @var Currency|null $currency */
            $currency = Currency::query()
                ->where('code', $currencyCode)
                ->first();

            if ($currency === null || ! (bool) $currency->is_active) {
                throw DomainValidationException::withMessage('currency_code', 'العملة المختارة غير مفعّلة أو غير موجودة.');
            }

            $rawTargetCurrency = $data['target_currency_code'] ?? null;
            $targetCurrencyCode = ($rawTargetCurrency !== null && trim((string) $rawTargetCurrency) !== '')
                ? strtoupper(trim((string) $rawTargetCurrency))
                : CurrencyMath::BASE_CURRENCY;
            if (! in_array($targetCurrencyCode, [CurrencyMath::BASE_CURRENCY, 'YER'], true)) {
                throw DomainValidationException::withMessage('target_currency_code', 'الحساب المستهدف للسداد يجب أن يكون SAR أو YER.');
            }

            $amountOriginal = round((float) $data['amount'], 2);
            if ($amountOriginal <= 0.0) {
                throw DomainValidationException::withMessage('amount', 'مبلغ السداد يجب أن يكون أكبر من صفر.');
            }

            $exchangeRate = (float) $currency->exchange_rate;
            $amountBase = CurrencyMath::toSar(
                $amountOriginal,
                (string) $currency->code,
                $exchangeRate,
                $currency->resolvedRateMode(),
            );
            if ($amountBase <= 0.0) {
                throw DomainValidationException::withMessage('amount', 'القيمة المحوّلة بالريال السعودي يجب أن تكون أكبر من صفر.');
            }

            if ((string) $currency->code === $targetCurrencyCode) {
                $targetAmount = $amountOriginal;
            } elseif ($targetCurrencyCode === CurrencyMath::BASE_CURRENCY) {
                $targetAmount = $amountBase;
            } else {
                $yerCurrency = $currency->code === 'YER'
                    ? $currency
                    : Currency::query()->where('code', 'YER')->where('is_active', true)->first();
                $yerRate = max(0.0001, (float) ($yerCurrency?->exchange_rate ?? 530.0));
                $yerMode = $yerCurrency?->resolvedRateMode() ?? CurrencyMath::MODE_UNITS_PER_SAR;
                $targetAmount = CurrencyMath::fromSar($amountBase, 'YER', $yerRate, $yerMode, false);
                $exchangeRate = $currency->code === CurrencyMath::BASE_CURRENCY ? $yerRate : $exchangeRate;
            }

            $now = now('Asia/Aden');
            $receiptNumber = $this->generateNextOfficeReceiptNumber($now);

            $rawNotes = isset($data['notes']) ? trim((string) $data['notes']) : '';
            $noteText = $rawNotes !== ''
                ? "تسديد مباشر في الإدارة: {$rawNotes}"
                : 'تسديد مباشر في الإدارة';
            $noteText = mb_substr($noteText, 0, 250);

            $payment = Payment::query()->create([
                'client_uuid' => (string) Str::uuid(),
                'receipt_number' => $receiptNumber,
                'distributor_id' => null,
                'customer_id' => $lockedCustomer->id,
                'settlement_cycle_id' => null,
                'invoice_id' => null,
                'currency_code' => $currency->code,
                'target_currency_code' => $targetCurrencyCode,
                'exchange_rate' => number_format($exchangeRate, 4, '.', ''),
                'amount_original' => number_format($amountOriginal, 2, '.', ''),
                'amount_base' => number_format($amountBase, 2, '.', ''),
                'amount_sar' => number_format($amountBase, 2, '.', ''),
                'target_amount' => number_format($targetAmount, 2, '.', ''),
                'note' => $noteText,
                'print_count' => 0,
                'device_created_at' => $now,
                'synced_at' => $now,
            ]);

            $balanceColumn = $targetCurrencyCode === 'YER' ? 'balance_yer' : 'current_balance';
            $oldBalance = round((float) $lockedCustomer->{$balanceColumn}, 2);
            $newBalance = round($oldBalance - $targetAmount, 2);

            CustomerLedgerEntry::query()->create([
                'customer_id' => $lockedCustomer->id,
                'distributor_id' => null,
                'settlement_cycle_id' => null,
                'entry_type' => 'payment',
                'reference_id' => $payment->id,
                'currency_code' => $currency->code,
                'account_currency_code' => $targetCurrencyCode,
                'exchange_rate' => number_format($exchangeRate, 4, '.', ''),
                'amount_original' => number_format($amountOriginal, 2, '.', ''),
                'debit' => '0.00',
                'credit' => number_format($targetAmount, 2, '.', ''),
                'balance_after' => number_format($newBalance, 2, '.', ''),
                'note' => $noteText,
                'device_created_at' => $now,
                'created_at' => $now,
            ]);

            $lockedCustomer->update([
                $balanceColumn => number_format($newBalance, 2, '.', ''),
                'last_transaction_at' => $now,
            ]);

            $targetUnitSymbol = $targetCurrencyCode === 'YER' ? 'ر.ي' : 'ر.س';

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'office_payment_recorded',
                'entity_type' => 'Payment',
                'entity_id' => $payment->id,
                'old_values' => [
                    'customer_balance' => $oldBalance,
                    'target_currency_code' => $targetCurrencyCode,
                ],
                'new_values' => [
                    'customer_id' => $lockedCustomer->id,
                    'customer_name' => $lockedCustomer->name,
                    'receipt_number' => $receiptNumber,
                    'currency_code' => $currency->code,
                    'target_currency_code' => $targetCurrencyCode,
                    'exchange_rate' => $exchangeRate,
                    'amount_original' => $amountOriginal,
                    'amount_sar' => $amountBase,
                    'target_amount' => $targetAmount,
                    'amount_yer' => $amountBase,
                    'customer_balance' => $newBalance,
                    'summary' => "تسديد مباشر في الإدارة ({$lockedCustomer->name}): "
                        .number_format($amountOriginal, 2)." {$currency->code}"
                        .' (= '.number_format($targetAmount, 2)." {$targetUnitSymbol}) — سند #{$receiptNumber}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $now,
                'created_at' => $now,
            ]);

            return [
                'payment' => $payment->load([
                    'customer:id,name,phone,region_id,address,current_balance,balance_yer',
                    'customer.region:id,name',
                    'distributor:id,name',
                    'currency:code,name_ar,symbol',
                    'invoice:id,invoice_number,currency_code',
                ]),
                'customer' => $this->loadRelations($lockedCustomer->fresh() ?? $lockedCustomer),
            ];
        });

        return [
            'payment' => $this->transactionService->formatPaymentItem($result['payment']),
            'customer' => (new AdminCustomerResource($result['customer']))->resolve(),
        ];
    }

    public function loadRelations(Customer $customer): Customer
    {
        return $customer
            ->load('region:id,name')
            ->loadCount(['invoices', 'payments']);
    }

    private function generateNextOfficeReceiptNumber(Carbon $date): string
    {
        $prefix = 'OFF-'.$date->format('Ymd').'-';
        $prefixLen = strlen($prefix);

        $lastReceiptNumber = Payment::query()
            ->where('receipt_number', 'like', $prefix.'%')
            ->orderByRaw('CAST(SUBSTRING(receipt_number, ?) AS UNSIGNED) DESC', [$prefixLen + 1])
            ->lockForUpdate()
            ->value('receipt_number');

        $nextSeq = 1;
        if (is_string($lastReceiptNumber) && str_starts_with($lastReceiptNumber, $prefix)) {
            $nextSeq = ((int) substr($lastReceiptNumber, $prefixLen)) + 1;
        }

        return $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    private function toWesternDigits(string $input): string
    {
        return str_replace(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            $input
        );
    }

    private function parseTimestamp(mixed $value): Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return now('Asia/Aden');
        }

        $trimmed = trim($value);
        $hasTz = (bool) preg_match('/(Z|[+-]\d{2}:?\d{2})$/i', $trimmed);

        return $hasTz
            ? Carbon::parse($trimmed)->setTimezone('Asia/Aden')
            : Carbon::parse($trimmed, 'Asia/Aden');
    }
}
