<?php

namespace App\Services;

use App\Exceptions\DomainValidationException;
use App\Http\Resources\Distributor\LedgerEntryResource;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\CustomerLedgerEntry;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SalesReturn;
use App\Models\SettlementCycle;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class StatementService
{
    /**
     * Reconcile any discrepancy between customers.current_balance and customer_ledger_entries
     * for all customers (idempotent, safe for repeated runs).
     */
    public static function reconcileAllOpeningBalances(): int
    {
        $reconciledCount = 0;

        Customer::query()
            ->orderBy('id')
            ->chunkById(100, function ($customers) use (&$reconciledCount): void {
                foreach ($customers as $customer) {
                    if (self::reconcileCustomerOpeningBalance($customer)) {
                        $reconciledCount++;
                    }
                }
            });

        return $reconciledCount;
    }

    /**
     * Ensure a customer with an opening/seeded current_balance discrepancy has a matching
     * opening_balance entry in customer_ledger_entries and sequentially accurate running balances.
     */
    public static function reconcileCustomerOpeningBalance(Customer $customer, ?int $fallbackDistributorId = null): bool
    {
        return DB::transaction(function () use ($customer, $fallbackDistributorId): bool {
            /** @var Customer|null $lockedCustomer */
            $lockedCustomer = Customer::query()
                ->whereKey($customer->id)
                ->lockForUpdate()
                ->first();

            if ($lockedCustomer === null) {
                return false;
            }

            $hasMultiAccountEntries = CustomerLedgerEntry::query()
                ->where('customer_id', $lockedCustomer->id)
                ->where(function ($sub): void {
                    $sub->whereNotNull('customer_account_id')
                        ->where('entry_type', '!=', 'opening_balance');
                })
                ->exists();

            if ($hasMultiAccountEntries) {
                return false;
            }

            $accountsCountWithBalance = CustomerAccount::query()
                ->where('customer_id', $lockedCustomer->id)
                ->where('current_balance', '!=', '0.00')
                ->count();

            if ($accountsCountWithBalance > 1) {
                return false;
            }

            $sums = CustomerLedgerEntry::query()
                ->where('customer_id', $lockedCustomer->id)
                ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
                ->first();

            $netLedger = round((float) ($sums->total_debit ?? 0) - (float) ($sums->total_credit ?? 0), 2);
            $targetBalance = round((float) $lockedCustomer->current_balance, 2);
            $diff = round($targetBalance - $netLedger, 2);

            if (abs($diff) <= 0.009) {
                return false;
            }

            $alreadyHasOpening = CustomerLedgerEntry::query()
                ->where('customer_id', $lockedCustomer->id)
                ->where('entry_type', 'opening_balance')
                ->exists();

            if ($alreadyHasOpening) {
                return false;
            }

            $distributorId = $lockedCustomer->created_by
                ?: $fallbackDistributorId
                ?: User::query()->where('role', 'distributor')->value('id')
                ?: User::query()->value('id');

            $cycleId = $distributorId
                ? SettlementCycle::query()
                    ->where('distributor_id', $distributorId)
                    ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
                    ->orderByDesc('id')
                    ->value('id')
                : null;

            $now = now('Asia/Aden');
            $openingDate = $lockedCustomer->device_created_at
                ?? $lockedCustomer->created_at
                ?? $now;

            $debit = $diff > 0 ? number_format($diff, 2, '.', '') : '0.00';
            $credit = $diff < 0 ? number_format(abs($diff), 2, '.', '') : '0.00';

            $yerAccountId = CustomerAccount::query()
                ->where('customer_id', $lockedCustomer->id)
                ->where('currency_code', 'YER')
                ->value('id');

            CustomerLedgerEntry::query()->create([
                'customer_id' => $lockedCustomer->id,
                'customer_account_id' => $yerAccountId,
                'distributor_id' => $distributorId,
                'settlement_cycle_id' => $cycleId,
                'entry_type' => 'opening_balance',
                'reference_id' => null,
                'currency_code' => 'YER',
                'exchange_rate' => '1.0000',
                'amount_original' => number_format(abs($diff), 2, '.', ''),
                'debit' => $debit,
                'credit' => $credit,
                'balance_after' => number_format($diff, 2, '.', ''),
                'note' => 'رصيد افتتاحي',
                'device_created_at' => $openingDate,
                'created_at' => $lockedCustomer->created_at ?? $now,
            ]);

            $entries = CustomerLedgerEntry::query()
                ->where('customer_id', $lockedCustomer->id)
                ->orderByRaw("CASE WHEN entry_type = 'opening_balance' THEN 0 ELSE 1 END ASC")
                ->orderBy('created_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $running = 0.0;
            foreach ($entries as $entry) {
                $running = round($running + (float) $entry->debit - (float) $entry->credit, 2);
                $formattedRunning = number_format($running, 2, '.', '');
                if ((string) $entry->balance_after !== $formattedRunning) {
                    $entry->balance_after = $formattedRunning;
                    $entry->save();
                }
            }

            return true;
        });
    }

    /**
     * Build a customer's account statement with period totals and paginated chronological ledger entries (zero N+1 queries).
     *
     * @param  array{from_date?: mixed, to_date?: mixed, type?: mixed, per_page?: mixed, page?: mixed, customer_account_id?: mixed, currency_code?: mixed}  $filters
     * @return array<string, mixed>
     */
    public function getCustomerStatement(Customer $customer, array $filters = [], ?User $distributor = null): array
    {
        if ($distributor !== null && ! $distributor->canAccessRegion((int) $customer->region_id)) {
            throw new AccessDeniedHttpException('لا تملك صلاحية الوصول أو التعامل مع بقالة خارج مناطق خط سيرك.');
        }

        self::reconcileCustomerOpeningBalance($customer);
        $customer->refresh();
        $customer->loadMissing([
            'region:id,name',
            'accounts' => fn ($q) => $q->orderBy('id'),
        ]);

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
                throw DomainValidationException::withMessage('customer_account_id', 'حساب البقالة المحدد غير موجود أو لا يخص هذا العميل.');
            }
        } elseif ($requestedCurrency !== null) {
            $selectedAccount = $customer->accounts->firstWhere('currency_code', $requestedCurrency);
            if ($selectedAccount === null) {
                throw DomainValidationException::withMessage('currency_code', "لا يوجد حساب مفتوح للبقالة بعملة ({$requestedCurrency}).");
            }
        }

        $baseQuery = CustomerLedgerEntry::query()
            ->where('customer_id', $customer->id);

        if ($selectedAccount !== null) {
            $baseQuery->where(function ($sub) use ($selectedAccount): void {
                $sub->where('customer_account_id', $selectedAccount->id);
                if (strtoupper((string) $selectedAccount->currency_code) === 'YER') {
                    $sub->orWhere(function ($legacy): void {
                        $legacy->whereNull('customer_account_id')
                            ->where('currency_code', 'YER');
                    });
                }
            });
        }

        if (! empty($filters['from_date']) && is_string($filters['from_date'])) {
            $from = Carbon::parse($filters['from_date'], 'Asia/Aden')->startOfDay();
            $baseQuery->where('created_at', '>=', $from);
        }

        if (! empty($filters['to_date']) && is_string($filters['to_date'])) {
            $to = Carbon::parse($filters['to_date'], 'Asia/Aden')->endOfDay();
            $baseQuery->where('created_at', '<=', $to);
        }

        // Compute summary totals across the customer's full period ledger in a single aggregate query
        $periodTotals = (clone $baseQuery)
            ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
            ->first();
        $totalDebit = number_format((float) ($periodTotals?->total_debit ?? 0), 2, '.', '');
        $totalCredit = number_format((float) ($periodTotals?->total_credit ?? 0), 2, '.', '');

        if (! empty($filters['type']) && is_string($filters['type'])) {
            $type = strtolower(trim($filters['type']));
            if (in_array($type, ['invoice', 'payment', 'return', 'adjustment', 'opening_balance'], true)) {
                $baseQuery->where('entry_type', $type);
            } elseif ($type === 'debit') {
                $baseQuery->where('debit', '>', 0);
            } elseif ($type === 'credit') {
                $baseQuery->where('credit', '>', 0);
            }
        }

        $perPage = isset($filters['per_page']) && (int) $filters['per_page'] > 0
            ? min(200, (int) $filters['per_page'])
            : 50;

        $paginator = $baseQuery
            ->orderByRaw("CASE WHEN entry_type = 'opening_balance' THEN 0 ELSE 1 END ASC")
            ->orderBy('id')
            ->paginate($perPage);

        $entries = $paginator->getCollection();

        self::hydrateLedgerEntriesRelations($entries);

        $accountEntryStats = CustomerLedgerEntry::query()
            ->where('customer_id', $customer->id)
            ->selectRaw('customer_account_id, COUNT(*) as cnt, MAX(created_at) as last_entry_at')
            ->groupBy('customer_account_id')
            ->get()
            ->keyBy('customer_account_id');

        $accountsPayload = $customer->accounts->map(static function (CustomerAccount $acc) use ($accountEntryStats): array {
            $stat = $accountEntryStats->get($acc->id);

            return [
                'id' => (int) $acc->id,
                'currency_code' => (string) $acc->currency_code,
                'opening_balance' => number_format((float) $acc->opening_balance, 2, '.', ''),
                'current_balance' => number_format((float) $acc->current_balance, 2, '.', ''),
                'entries_count' => (int) ($stat?->cnt ?? 0),
                'last_entry_at' => $stat?->last_entry_at !== null
                    ? Carbon::parse((string) $stat->last_entry_at, (string) config('app.timezone', 'Asia/Aden'))
                        ->setTimezone('Asia/Aden')
                        ->toIso8601String()
                    : null,
                'is_active' => (bool) $acc->is_active,
            ];
        })->values()->all();

        $summaryCurrentBalance = $selectedAccount !== null
            ? number_format((float) $selectedAccount->current_balance, 2, '.', '')
            : $customer->current_balance;

        return [
            'customer' => [
                'id' => $customer->id,
                'client_uuid' => $customer->client_uuid,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'phone_local' => Customer::formatLocalPhone($customer->phone),
                'address' => $customer->address,
                'region_id' => $customer->region_id,
                'region' => $customer->region?->name,
                'current_balance' => $customer->current_balance,
                'credit_limit' => $customer->credit_limit,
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
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'current_balance' => $summaryCurrentBalance,
                'entries_count' => $paginator->total(),
            ],
            'entries' => LedgerEntryResource::collection($entries)->resolve(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ];
    }

    /**
     * Batch-hydrate full invoice (with items/products/customer/distributor) and payment
     * (with currency/customer/distributor) payloads onto ledger entries with zero N+1 queries.
     *
     * @param  Collection<int, CustomerLedgerEntry>  $entries
     */
    public static function hydrateLedgerEntriesRelations(Collection $entries): void
    {
        if ($entries->isEmpty()) {
            return;
        }

        $invoiceIds = $entries
            ->where('entry_type', 'invoice')
            ->pluck('reference_id')
            ->filter()
            ->unique()
            ->values();

        $paymentIds = $entries
            ->where('entry_type', 'payment')
            ->pluck('reference_id')
            ->filter()
            ->unique()
            ->values();

        $returnIds = $entries
            ->where('entry_type', 'return')
            ->pluck('reference_id')
            ->filter()
            ->unique()
            ->values();

        $invoicesById = $invoiceIds->isNotEmpty()
            ? Invoice::query()
                ->whereIn('id', $invoiceIds)
                ->with([
                    'items.product',
                    'customer.region:id,name',
                    'customerAccount:id,customer_id,currency_code',
                    'distributor:id,name',
                ])
                ->get()
                ->keyBy('id')
            : collect();

        $paymentsById = $paymentIds->isNotEmpty()
            ? Payment::query()
                ->whereIn('id', $paymentIds)
                ->with([
                    'currency:code,name_ar,symbol',
                    'customer.region:id,name',
                    'customerAccount:id,customer_id,currency_code',
                    'distributor:id,name',
                    'invoice:id,invoice_number',
                ])
                ->get()
                ->keyBy('id')
            : collect();

        $returnsById = $returnIds->isNotEmpty()
            ? SalesReturn::query()
                ->whereIn('id', $returnIds)
                ->with([
                    'invoice:id,invoice_number',
                    'customer:id,name',
                    'distributor:id,name',
                    'items.product:id,name,major_unit_name,large_unit_name,small_unit_name,units_per_carton,is_carton_only,currency_code',
                ])
                ->get()
                ->keyBy('id')
            : collect();

        foreach ($entries as $entry) {
            if ($entry->entry_type === 'invoice') {
                $invoice = $invoicesById->get($entry->reference_id);
                $entry->setAttribute('resolved_reference_number', $invoice?->invoice_number);
                $entry->setRelation('invoice', $invoice);
            } elseif ($entry->entry_type === 'payment') {
                $payment = $paymentsById->get($entry->reference_id);
                $entry->setAttribute('resolved_reference_number', $payment?->receipt_number);
                $entry->setRelation('payment', $payment);
            } elseif ($entry->entry_type === 'return') {
                $salesReturn = $returnsById->get($entry->reference_id);
                $entry->setAttribute('resolved_reference_number', $salesReturn?->return_number);
                $entry->setRelation('salesReturn', $salesReturn);
            } else {
                $entry->setAttribute('resolved_reference_number', null);
            }
        }
    }
}
