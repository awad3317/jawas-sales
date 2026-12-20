<?php

namespace App\Services\Admin;

use App\Exceptions\DomainValidationException;
use App\Http\Resources\Admin\AdminCustomerResource;
use App\Http\Resources\Distributor\LedgerEntryResource;
use App\Models\AdminSyncLog;
use App\Models\AuditLog;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\CustomerLedgerEntry;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Region;
use App\Models\SalesReturn;
use App\Models\User;
use App\Services\CurrencyExchangeService;
use App\Services\SalesReturnService;
use App\Services\StatementService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminCustomerService
{
    public function __construct(
        public StatementService $statementService,
        public AdminTransactionService $transactionService,
        public ?CurrencyExchangeService $exchangeService = null,
    ) {
        $this->exchangeService ??= app(CurrencyExchangeService::class);
    }

    /**
     * List all customers across regions with optional search, region, balance_status, and active filters.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Customer>
     */
    public function listCustomers(array $filters = []): Collection
    {
        $query = Customer::query()
            ->with([
                'region:id,name',
                'accounts' => fn ($q) => $q->orderBy('id'),
            ])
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
            $query->where('current_balance', '>=', '0.01');
        } elseif ($balanceStatus === 'credit') {
            $query->where('current_balance', '<=', '-0.01');
        } elseif ($balanceStatus === 'settled') {
            $query->where('current_balance', '>', '-0.01')
                ->where('current_balance', '<', '0.01');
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
        $debtByCurrencyMap = [];
        $creditByCurrencyMap = [];

        foreach ($customers as $customer) {
            $bal = round((float) $customer->current_balance, 2);
            if ($bal > 0.009) {
                $totalDebt += $bal;
                $indebtedCount++;
            } elseif ($bal < -0.009) {
                $totalCredit += abs($bal);
            }

            if ($customer->relationLoaded('accounts') && $customer->accounts->isNotEmpty()) {
                $hasAnyPositive = false;
                foreach ($customer->accounts as $acc) {
                    $accBal = round((float) $acc->current_balance, 2);
                    $accCurr = strtoupper(trim((string) $acc->currency_code));
                    if ($accBal > 0.009) {
                        $debtByCurrencyMap[$accCurr] = ($debtByCurrencyMap[$accCurr] ?? 0.0) + $accBal;
                        $hasAnyPositive = true;
                    } elseif ($accBal < -0.009) {
                        $creditByCurrencyMap[$accCurr] = ($creditByCurrencyMap[$accCurr] ?? 0.0) + abs($accBal);
                    }
                }
                if ($hasAnyPositive && $bal <= 0.009) {
                    $indebtedCount++;
                }
            } elseif ($bal > 0.009) {
                $debtByCurrencyMap['YER'] = ($debtByCurrencyMap['YER'] ?? 0.0) + $bal;
            } elseif ($bal < -0.009) {
                $creditByCurrencyMap['YER'] = ($creditByCurrencyMap['YER'] ?? 0.0) + abs($bal);
            }
        }

        return [
            'total_customers' => $customers->count(),
            'indebted_customers_count' => $indebtedCount,
            'total_debt_yer' => round($totalDebt, 2),
            'total_credit_yer' => round($totalCredit, 2),
            'debt_by_currency' => CurrencyExchangeService::normalizeCurrencyTotals($debtByCurrencyMap),
            'credit_by_currency' => CurrencyExchangeService::normalizeCurrencyTotals($creditByCurrencyMap),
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
            if (! is_finite($openingBalance) || $openingBalance < 0.0 || $openingBalance > 99999999.99) {
                throw DomainValidationException::withMessage('opening_balance', 'الرصيد الافتتاحي غير صالح أو يتجاوز الحد المسموح به.');
            }

            $openingCurrencyCode = strtoupper(trim((string) ($data['opening_balance_currency'] ?? $data['currency_code'] ?? 'YER')));
            if ($openingCurrencyCode === '') {
                $openingCurrencyCode = 'YER';
            }
            $openingBaseRate = $this->exchangeService->getBaseRate($openingCurrencyCode);
            $openingBalanceYer = round($openingBalance * $openingBaseRate, 2);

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
                'current_balance' => number_format($openingBalanceYer, 2, '.', ''),
                'last_transaction_at' => $openingBalance > 0.009 ? $deviceCreatedAt : null,
                'is_active' => $isActive,
                'device_created_at' => $deviceCreatedAt,
                'synced_at' => $now,
            ]);

            $sarAccount = $customer->accountFor('SAR') ?? $customer->openCurrencyAccount('SAR', 0.0);
            $yerAccount = $customer->accountFor('YER') ?? $customer->openCurrencyAccount('YER', 0.0);

            // Reset default SAR account so opening balance lands strictly in the requested currency account
            $sarAccount->update(['opening_balance' => '0.00', 'current_balance' => '0.00']);
            $yerAccount->update(['opening_balance' => '0.00', 'current_balance' => '0.00']);

            $targetOpeningAccount = $customer->openCurrencyAccount($openingCurrencyCode, 0.0);
            if ($openingBalance > 0.009) {
                $formattedOpening = number_format($openingBalance, 2, '.', '');
                $targetOpeningAccount->update([
                    'opening_balance' => $formattedOpening,
                    'current_balance' => $formattedOpening,
                ]);

                CustomerLedgerEntry::query()->create([
                    'customer_id' => $customer->id,
                    'customer_account_id' => $targetOpeningAccount->id,
                    'distributor_id' => null,
                    'settlement_cycle_id' => null,
                    'entry_type' => 'opening_balance',
                    'reference_id' => null,
                    'currency_code' => $openingCurrencyCode,
                    'exchange_rate' => '1.0000',
                    'amount_original' => $formattedOpening,
                    'debit' => $formattedOpening,
                    'credit' => '0.00',
                    'balance_after' => $formattedOpening,
                    'note' => "رصيد افتتاحي ({$openingCurrencyCode})",
                    'device_created_at' => $deviceCreatedAt,
                    'created_at' => $customer->created_at ?? $now,
                ]);
            }

            $this->exchangeService->syncCustomerTotalBaseBalance($customer);
            $customer->save();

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
                        .($openingBalance > 0 ? ' — رصيد افتتاحي: '.number_format($openingBalance, 2).' ر.ي' : ''),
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
        $customer->loadMissing([
            'region:id,name',
            'accounts' => fn ($q) => $q->orderBy('id'),
        ]);

        $now = now('Asia/Aden');

        $selectedAccount = null;
        $requestedAccountId = isset($filters['customer_account_id']) && is_numeric($filters['customer_account_id'])
            ? (int) $filters['customer_account_id']
            : null;
        $requestedCurrency = isset($filters['currency_code']) && is_string($filters['currency_code']) && trim($filters['currency_code']) !== ''
            ? strtoupper(trim($filters['currency_code']))
            : null;

        if ($requestedAccountId !== null) {
            $selectedAccount = $customer->accounts->firstWhere('id', $requestedAccountId);
            if ($selectedAccount === null) {
                throw DomainValidationException::withMessage('customer_account_id', 'حساب البقالة المحدد غير موجود أو لا يخص هذه البقالة.');
            }
        } elseif ($requestedCurrency !== null) {
            $selectedAccount = $customer->accounts->firstWhere('currency_code', $requestedCurrency);
            if ($selectedAccount === null) {
                throw DomainValidationException::withMessage('currency_code', "لا يوجد حساب مفتوح للبقالة بعملة ({$requestedCurrency}).");
            }
        }

        $applyAccountScope = static function ($query) use ($selectedAccount): void {
            if ($selectedAccount === null) {
                return;
            }
            $query->where(function ($sub) use ($selectedAccount): void {
                $sub->where('customer_account_id', $selectedAccount->id);
                if (strtoupper((string) $selectedAccount->currency_code) === 'YER') {
                    $sub->orWhere(function ($legacy): void {
                        $legacy->whereNull('customer_account_id')
                            ->where('currency_code', 'YER');
                    });
                }
            });
        };

        $from = (! empty($filters['from_date']) && is_string($filters['from_date']))
            ? Carbon::parse($filters['from_date'], 'Asia/Aden')->startOfDay()
            : null;
        $to = (! empty($filters['to_date']) && is_string($filters['to_date']))
            ? Carbon::parse($filters['to_date'], 'Asia/Aden')->endOfDay()
            : null;

        $openingBalance = 0.0;
        if ($from !== null) {
            $preQuery = CustomerLedgerEntry::query()
                ->where('customer_id', $customer->id)
                ->where('created_at', '<', $from);
            $applyAccountScope($preQuery);

            $preSums = $preQuery
                ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
                ->first();
            $openingBalance = round((float) ($preSums->total_debit ?? 0) - (float) ($preSums->total_credit ?? 0), 2);
        }

        $baseQuery = CustomerLedgerEntry::query()
            ->where('customer_id', $customer->id);
        $applyAccountScope($baseQuery);

        if ($from !== null) {
            $baseQuery->where('created_at', '>=', $from);
        }

        if ($to !== null) {
            $baseQuery->where('created_at', '<=', $to);
        }

        $periodSums = (clone $baseQuery)
            ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
            ->first();

        $totalDebitFloat = round((float) ($periodSums->total_debit ?? 0.0), 2);
        $totalCreditFloat = round((float) ($periodSums->total_credit ?? 0.0), 2);
        $totalDebit = number_format($totalDebitFloat, 2, '.', '');
        $totalCredit = number_format($totalCreditFloat, 2, '.', '');

        $filteredQuery = clone $baseQuery;
        if (! empty($filters['type']) && is_string($filters['type'])) {
            $type = strtolower(trim($filters['type']));
            if (in_array($type, ['invoice', 'payment', 'return', 'adjustment', 'opening_balance'], true)) {
                $filteredQuery->where('entry_type', $type);
            } elseif ($type === 'debit') {
                $filteredQuery->where('debit', '>', 0);
            } elseif ($type === 'credit') {
                $filteredQuery->where('credit', '>', 0);
            }
        }

        $orderedQuery = $filteredQuery
            ->orderByRaw("CASE WHEN entry_type = 'opening_balance' THEN 0 ELSE 1 END ASC")
            ->orderBy('created_at')
            ->orderBy('id');

        $perPageParam = isset($filters['per_page']) && (int) $filters['per_page'] > 0
            ? min(200, (int) $filters['per_page'])
            : null;

        if ($perPageParam !== null) {
            $paginator = $orderedQuery->paginate($perPageParam);
            $entries = $paginator->getCollection();
            $paginationMeta = [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ];
        } else {
            $entries = $orderedQuery->get();
            $totalCount = $entries->count();
            $paginationMeta = [
                'current_page' => 1,
                'per_page' => max(1, $totalCount),
                'total' => $totalCount,
                'last_page' => 1,
            ];
        }

        StatementService::hydrateLedgerEntriesRelations($entries);

        $actorIds = $entries->pluck('distributor_id')->filter()->unique()->values();
        $actorsById = $actorIds->isNotEmpty()
            ? User::query()->whereIn('id', $actorIds)->pluck('name', 'id')
            : collect();

        $resolvedEntries = [];
        foreach ($entries as $entry) {
            $resolved = (new LedgerEntryResource($entry))->resolve();
            $entryType = (string) ($resolved['entry_type'] ?? $entry->entry_type);
            $typeLabel = match ($entryType) {
                'invoice' => 'فاتورة مبيعات',
                'payment' => 'سند قبض',
                'return' => 'مرتجع مبيعات',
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
            } elseif ($entryType === 'return') {
                $actorName = $entry->salesReturn?->distributor?->name ?? ($actorsById[$entry->distributor_id] ?? 'الموزع');
            } elseif ($entry->distributor_id !== null) {
                $actorName = $actorsById[$entry->distributor_id] ?? null;
            }

            $resolved['type'] = $entryType;
            $resolved['type_label'] = $typeLabel;
            $resolved['description'] = trim((string) ($resolved['note'] ?? '')) !== ''
                ? (string) $resolved['note']
                : $typeLabel;
            $resolved['actor_name'] = $actorName;
            $resolvedEntries[] = $resolved;
        }

        $customerInvoicesQuery = Invoice::query()
            ->with([
                'customer:id,name,phone,region_id,address,current_balance',
                'customer.region:id,name',
                'customerAccount:id,customer_id,currency_code',
                'distributor:id,name',
                'items.product:id,name,sku,major_unit_name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,carton_price,small_unit_price,currency_code',
            ])
            ->where('customer_id', $customer->id);

        if ($selectedAccount !== null) {
            $customerInvoicesQuery->where(function ($sub) use ($selectedAccount): void {
                $sub->where('customer_account_id', $selectedAccount->id)
                    ->orWhere(function ($fallback) use ($selectedAccount): void {
                        $fallback->whereNull('customer_account_id')
                            ->where('currency_code', $selectedAccount->currency_code);
                    });
            });
        }

        $customerInvoices = $customerInvoicesQuery
            ->orderByDesc('device_created_at')
            ->orderByDesc('id')
            ->get();

        $formattedInvoices = $customerInvoices->map(function (Invoice $invoice) use ($now): array {
            $item = $this->transactionService->formatInvoiceItem($invoice, $now);
            $item['created_at'] = $item['issued_at'];

            return $item;
        })->values()->all();

        $customerPaymentsQuery = Payment::query()
            ->with([
                'customer:id,name,phone,region_id,address,current_balance',
                'customer.region:id,name',
                'customerAccount:id,customer_id,currency_code',
                'distributor:id,name',
                'currency:code,name_ar,symbol',
                'invoice:id,invoice_number',
            ])
            ->where('customer_id', $customer->id);

        if ($selectedAccount !== null) {
            $customerPaymentsQuery->where(function ($sub) use ($selectedAccount): void {
                $sub->where('customer_account_id', $selectedAccount->id);
                if (strtoupper((string) $selectedAccount->currency_code) === 'YER') {
                    $sub->orWhereNull('customer_account_id');
                }
            });
        }

        $customerPayments = $customerPaymentsQuery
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

        $customerReturnsQuery = SalesReturn::query()
            ->with([
                'invoice:id,invoice_number',
                'customer:id,name',
                'distributor:id,name',
                'items.product:id,name,major_unit_name,large_unit_name,small_unit_name,units_per_carton,is_carton_only,currency_code',
            ])
            ->where('customer_id', $customer->id);

        if ($selectedAccount !== null) {
            $customerReturnsQuery->where('currency_code', $selectedAccount->currency_code);
        }

        $customerReturns = $customerReturnsQuery
            ->orderByDesc('returned_at')
            ->orderByDesc('id')
            ->get();

        $creditReturnsMap = [];
        $cashReturnsMap = [];
        $totalReturnsMap = [];
        foreach ($customerReturns as $ret) {
            $retCurr = strtoupper(trim((string) ($ret->currency_code ?: 'SAR')));
            $retAmt = round((float) $ret->total_amount, 2);
            $totalReturnsMap[$retCurr] = round(($totalReturnsMap[$retCurr] ?? 0.0) + $retAmt, 2);
            if ($ret->settlement_type === 'cash') {
                $cashReturnsMap[$retCurr] = round(($cashReturnsMap[$retCurr] ?? 0.0) + $retAmt, 2);
            } else {
                $creditReturnsMap[$retCurr] = round(($creditReturnsMap[$retCurr] ?? 0.0) + $retAmt, 2);
            }
        }
        $creditReturnsByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($creditReturnsMap);
        $cashReturnsByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($cashReturnsMap);
        $totalReturnsByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($totalReturnsMap);
        $formattedReturns = $customerReturns
            ->map(static fn (SalesReturn $ret): array => SalesReturnService::formatReturnSummary($ret))
            ->values()
            ->all();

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

        $closingBalanceFloat = $to !== null
            ? round($openingBalance + $totalDebitFloat - $totalCreditFloat, 2)
            : round((float) ($selectedAccount !== null ? $selectedAccount->current_balance : $customer->current_balance), 2);

        $createdAtIso = ($customer->created_at ?? $now)->copy()->setTimezone('Asia/Aden')->toIso8601String();
        $accountsPayload = $customer->accounts->map(static fn (CustomerAccount $acc): array => [
            'id' => (int) $acc->id,
            'currency_code' => (string) $acc->currency_code,
            'opening_balance' => number_format((float) $acc->opening_balance, 2, '.', ''),
            'current_balance' => number_format((float) $acc->current_balance, 2, '.', ''),
            'is_active' => (bool) $acc->is_active,
        ])->values()->all();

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
                'credit_limit' => $customer->credit_limit,
                'created_at' => $createdAtIso,
                'accounts' => $accountsPayload,
            ],
            'accounts' => $accountsPayload,
            'selected_account' => $selectedAccount !== null ? [
                'id' => (int) $selectedAccount->id,
                'currency_code' => (string) $selectedAccount->currency_code,
                'opening_balance' => number_format((float) $selectedAccount->opening_balance, 2, '.', ''),
                'current_balance' => number_format((float) $selectedAccount->current_balance, 2, '.', ''),
                'is_active' => (bool) $selectedAccount->is_active,
            ] : null,
            'summary' => [
                'currency_code' => $selectedAccount !== null ? (string) $selectedAccount->currency_code : null,
                'opening_balance' => number_format($openingBalance, 2, '.', ''),
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'closing_balance' => number_format($closingBalanceFloat, 2, '.', ''),
                'current_balance' => $selectedAccount !== null
                    ? number_format((float) $selectedAccount->current_balance, 2, '.', '')
                    : $customer->current_balance,
                'entries_count' => $paginationMeta['total'],
                'invoices_count' => count($formattedInvoices),
                'payments_count' => count($formattedPayments),
                'returns_count' => count($formattedReturns),
                'credit_returns_by_currency' => $creditReturnsByCurrency,
                'cash_returns_by_currency' => $cashReturnsByCurrency,
                'total_returns_by_currency' => $totalReturnsByCurrency,
                'first_transaction_at' => $firstTxAt,
                'last_transaction_at' => $lastTxAt,
            ],
            'ledger' => $resolvedEntries,
            'entries' => $resolvedEntries,
            'invoices' => $formattedInvoices,
            'payments' => $formattedPayments,
            'sales_returns' => $formattedReturns,
            'credit_returns_by_currency' => $creditReturnsByCurrency,
            'cash_returns_by_currency' => $cashReturnsByCurrency,
            'total_returns_by_currency' => $totalReturnsByCurrency,
            'pagination' => $paginationMeta,
        ];
    }

    /**
     * Open a dedicated currency sub-account (e.g. USD) for a customer with optional opening balance.
     *
     * @param  array{currency_code: string, opening_balance?: float|int|string|null}  $data
     * @return array<string, mixed>
     */
    public function openAccount(User $admin, Customer $customer, array $data): array
    {
        $currencyCode = strtoupper(trim((string) $data['currency_code']));
        $openingBalance = isset($data['opening_balance']) && $data['opening_balance'] !== '' && $data['opening_balance'] !== null
            ? round((float) $data['opening_balance'], 2)
            : 0.0;

        if ($openingBalance < 0.0) {
            throw DomainValidationException::withMessage('opening_balance', 'الرصيد الافتتاحي لا يمكن أن يكون سالباً.');
        }

        // Verify currency exists and is active
        $this->exchangeService->getBaseRate($currencyCode);

        $account = DB::transaction(function () use ($admin, $customer, $currencyCode, $openingBalance): CustomerAccount {
            /** @var Customer $lockedCustomer */
            $lockedCustomer = Customer::query()
                ->whereKey($customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            $exists = CustomerAccount::query()
                ->where('customer_id', $lockedCustomer->id)
                ->where('currency_code', $currencyCode)
                ->exists();

            if ($exists) {
                throw DomainValidationException::withMessage(
                    'currency_code',
                    "حساب العملة ({$currencyCode}) مفتوح مسبقاً لهذه البقالة."
                );
            }

            $now = now('Asia/Aden');
            $formattedOpening = number_format($openingBalance, 2, '.', '');

            $newAccount = CustomerAccount::query()->create([
                'customer_id' => $lockedCustomer->id,
                'currency_code' => $currencyCode,
                'opening_balance' => $formattedOpening,
                'current_balance' => $formattedOpening,
                'is_active' => true,
            ]);

            if ($openingBalance > 0.009) {
                CustomerLedgerEntry::query()->create([
                    'customer_id' => $lockedCustomer->id,
                    'customer_account_id' => $newAccount->id,
                    'distributor_id' => null,
                    'settlement_cycle_id' => null,
                    'entry_type' => 'opening_balance',
                    'reference_id' => null,
                    'currency_code' => $currencyCode,
                    'exchange_rate' => '1.0000',
                    'amount_original' => $formattedOpening,
                    'debit' => $formattedOpening,
                    'credit' => '0.00',
                    'balance_after' => $formattedOpening,
                    'note' => "رصيد افتتاحي لحساب {$currencyCode}",
                    'device_created_at' => $now,
                    'created_at' => $now,
                ]);

                $this->exchangeService->syncCustomerTotalBaseBalance($lockedCustomer);
                $lockedCustomer->update([
                    'current_balance' => $lockedCustomer->current_balance,
                    'last_transaction_at' => $now,
                ]);
            }

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'customer_account_opened',
                'entity_type' => 'CustomerAccount',
                'entity_id' => $newAccount->id,
                'old_values' => null,
                'new_values' => [
                    'customer_id' => $lockedCustomer->id,
                    'customer_name' => $lockedCustomer->name,
                    'currency_code' => $currencyCode,
                    'opening_balance' => $openingBalance,
                    'summary' => "فتح حساب عملة ({$currencyCode}) للبقالة {$lockedCustomer->name}"
                        .($openingBalance > 0.0 ? " برصيد افتتاحي {$formattedOpening} {$currencyCode}" : ''),
                ],
                'is_red_flag' => false,
                'device_created_at' => $now,
                'created_at' => $now,
            ]);

            return $newAccount;
        });

        $refreshedCustomer = $this->loadRelations($customer->fresh() ?? $customer);

        return [
            'account' => [
                'id' => (int) $account->id,
                'customer_id' => (int) $account->customer_id,
                'currency_code' => (string) $account->currency_code,
                'opening_balance' => number_format((float) $account->opening_balance, 2, '.', ''),
                'current_balance' => number_format((float) $account->current_balance, 2, '.', ''),
                'is_active' => (bool) $account->is_active,
            ],
            'customer' => (new AdminCustomerResource($refreshedCustomer))->resolve(),
        ];
    }

    /**
     * Record a strictly online-only direct office debt settlement (does NOT affect any distributor cycle cash).
     *
     * @param  array<string, mixed>  $data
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

            $paidCurrencyCode = strtoupper(trim((string) ($data['paid_currency_code'] ?? $data['currency_code'] ?? '')));
            /** @var Currency|null $paidCurrency */
            $paidCurrency = Currency::query()
                ->where('code', $paidCurrencyCode)
                ->first();

            if ($paidCurrency === null || ! (bool) $paidCurrency->is_active) {
                throw DomainValidationException::withMessage('currency_code', 'العملة المختارة غير مفعّلة أو غير موجودة.');
            }

            $paidAmountActual = round((float) ($data['paid_amount'] ?? $data['amount'] ?? 0), 2);
            if (! is_finite($paidAmountActual) || $paidAmountActual <= 0.0 || $paidAmountActual > 99999999.99) {
                throw DomainValidationException::withMessage('amount', 'مبلغ السداد غير صالح أو يتجاوز الحد المسموح به.');
            }

            $targetInvoice = null;
            if (! empty($data['invoice_id'])) {
                $targetInvoice = Invoice::query()
                    ->whereKey((int) $data['invoice_id'])
                    ->lockForUpdate()
                    ->first();

                if ($targetInvoice === null || (int) $targetInvoice->customer_id !== (int) $lockedCustomer->id) {
                    throw DomainValidationException::withMessage('invoice_id', 'الفاتورة المحددة غير موجودة أو لا تخص هذه البقالة.');
                }
            }

            $this->exchangeService->syncLegacyZeroedYerAccountIfNeeded($lockedCustomer);

            $account = $this->resolveAndLockOfficeTargetAccount($lockedCustomer, $data, $targetInvoice);
            $accountCurrencyCode = strtoupper(trim((string) $account->currency_code));
            $isFullSettlement = filter_var($data['is_full_settlement'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $paidBaseRate = (float) $paidCurrency->exchange_rate;
            $amountBase = round($paidAmountActual * $paidBaseRate, 2);

            if ($isFullSettlement) {
                $targetOriginal = $targetInvoice !== null
                    ? max(0.0, round((float) $targetInvoice->grand_total_original - (float) $targetInvoice->paid_amount_original, 2))
                    : round((float) $account->current_balance, 2);

                if ($targetOriginal <= 0.009) {
                    throw DomainValidationException::withMessage('amount', 'لا يوجد رصيد مدين مستحق للتسوية الكاملة على هذا الحساب.');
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
                $invoiceRemainingOrig = max(
                    0.0,
                    round((float) $targetInvoice->grand_total_original - (float) $targetInvoice->paid_amount_original, 2)
                );

                if (($accountAmount - $invoiceRemainingOrig) > 0.009) {
                    throw DomainValidationException::withMessage('amount', 'مبلغ السند يتجاوز الرصيد المتبقي على الفاتورة المحددة.');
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
                'customer_account_id' => $account->id,
                'settlement_cycle_id' => null,
                'invoice_id' => $targetInvoice?->id,
                'currency_code' => $paidCurrencyCode,
                'paid_currency_code' => $paidCurrencyCode,
                'paid_amount' => number_format($paidAmountActual, 2, '.', ''),
                'exchange_rate' => number_format($storedRate, 4, '.', ''),
                'amount_original' => number_format($paidAmountActual, 2, '.', ''),
                'amount_base' => number_format($amountBase, 2, '.', ''),
                'account_amount' => number_format($accountAmount, 2, '.', ''),
                'note' => $noteText,
                'print_count' => 0,
                'device_created_at' => $now,
                'synced_at' => $now,
            ]);

            $oldAccountBalance = round((float) $account->current_balance, 2);
            $newAccountBalance = round($oldAccountBalance - $accountAmount, 2);
            $account->update([
                'current_balance' => number_format($newAccountBalance, 2, '.', ''),
            ]);

            CustomerLedgerEntry::query()->create([
                'customer_id' => $lockedCustomer->id,
                'customer_account_id' => $account->id,
                'distributor_id' => null,
                'settlement_cycle_id' => null,
                'entry_type' => 'payment',
                'reference_id' => $payment->id,
                'currency_code' => $accountCurrencyCode,
                'exchange_rate' => number_format($storedRate, 4, '.', ''),
                'amount_original' => number_format($paidAmountActual, 2, '.', ''),
                'debit' => '0.00',
                'credit' => number_format($accountAmount, 2, '.', ''),
                'balance_after' => number_format($newAccountBalance, 2, '.', ''),
                'note' => $noteText,
                'device_created_at' => $now,
                'created_at' => $now,
            ]);

            $oldCustomerBalance = round((float) $lockedCustomer->current_balance, 2);
            $newCustomerBalanceStr = $this->exchangeService->syncCustomerTotalBaseBalance($lockedCustomer);
            $lockedCustomer->update([
                'current_balance' => $newCustomerBalanceStr,
                'last_transaction_at' => $now,
            ]);

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'office_payment_recorded',
                'entity_type' => 'Payment',
                'entity_id' => $payment->id,
                'old_values' => [
                    'customer_balance' => $oldCustomerBalance,
                    'account_balance' => $oldAccountBalance,
                ],
                'new_values' => [
                    'customer_id' => $lockedCustomer->id,
                    'customer_name' => $lockedCustomer->name,
                    'customer_account_id' => $account->id,
                    'account_currency_code' => $accountCurrencyCode,
                    'receipt_number' => $receiptNumber,
                    'currency_code' => $paidCurrencyCode,
                    'paid_currency_code' => $paidCurrencyCode,
                    'exchange_rate' => $storedRate,
                    'amount_original' => $paidAmountActual,
                    'account_amount' => $accountAmount,
                    'amount_yer' => $amountBase,
                    'account_balance' => $newAccountBalance,
                    'customer_balance' => (float) $newCustomerBalanceStr,
                    'summary' => "تسديد مباشر في الإدارة ({$lockedCustomer->name}): "
                        .number_format($paidAmountActual, 2)." {$paidCurrencyCode}"
                        .' (-> '.number_format($accountAmount, 2)." {$accountCurrencyCode}) — سند #{$receiptNumber}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $now,
                'created_at' => $now,
            ]);

            return [
                'payment' => $payment->load([
                    'customer:id,name,phone,region_id,address,current_balance',
                    'customer.region:id,name',
                    'customerAccount:id,customer_id,currency_code,current_balance',
                    'distributor:id,name',
                    'currency:code,name_ar,symbol',
                    'invoice:id,invoice_number',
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
            ->load([
                'region:id,name',
                'accounts' => fn ($q) => $q->orderBy('id'),
            ])
            ->loadCount(['invoices', 'payments']);
    }

    /**
     * Resolve and lock the target CustomerAccount for a direct office payment.
     *
     * @param  array<string, mixed>  $data
     */
    private function resolveAndLockOfficeTargetAccount(Customer $customer, array $data, ?Invoice $targetInvoice = null): CustomerAccount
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
                "لا يوجد حساب مفتوح للبقالة بعملة ({$targetCode})، يرجى فتح الحساب أولاً."
            );
        }

        return $account;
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
