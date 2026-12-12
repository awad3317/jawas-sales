<?php

namespace App\Services;

use App\Http\Resources\Distributor\LedgerEntryResource;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Invoice;
use App\Models\Payment;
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

            $reconciledAny = false;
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

            foreach (['SAR', 'YER'] as $accountCurrency) {
                $sums = CustomerLedgerEntry::query()
                    ->where('customer_id', $lockedCustomer->id)
                    ->where('account_currency_code', $accountCurrency)
                    ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
                    ->first();

                $netLedger = round((float) ($sums->total_debit ?? 0) - (float) ($sums->total_credit ?? 0), 2);
                $targetBalance = $accountCurrency === 'YER'
                    ? round((float) ($lockedCustomer->balance_yer ?? 0), 2)
                    : round((float) $lockedCustomer->current_balance, 2);
                $diff = round($targetBalance - $netLedger, 2);

                if (abs($diff) <= 0.009) {
                    continue;
                }

                $alreadyHasOpening = CustomerLedgerEntry::query()
                    ->where('customer_id', $lockedCustomer->id)
                    ->where('account_currency_code', $accountCurrency)
                    ->where('entry_type', 'opening_balance')
                    ->exists();

                if ($alreadyHasOpening) {
                    continue;
                }

                $debit = $diff > 0 ? number_format($diff, 2, '.', '') : '0.00';
                $credit = $diff < 0 ? number_format(abs($diff), 2, '.', '') : '0.00';

                CustomerLedgerEntry::query()->create([
                    'customer_id' => $lockedCustomer->id,
                    'distributor_id' => $distributorId,
                    'settlement_cycle_id' => $cycleId,
                    'entry_type' => 'opening_balance',
                    'reference_id' => null,
                    'currency_code' => $accountCurrency,
                    'account_currency_code' => $accountCurrency,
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
                    ->where('account_currency_code', $accountCurrency)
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

                $reconciledAny = true;
            }

            return $reconciledAny;
        });
    }

    /**
     * Build a customer's account statement with period totals and paginated chronological ledger entries (zero N+1 queries).
     *
     * @param  array{from_date?: mixed, to_date?: mixed, type?: mixed, currency?: mixed, per_page?: mixed, page?: mixed}  $filters
     * @return array<string, mixed>
     */
    public function getCustomerStatement(Customer $customer, array $filters = [], ?User $distributor = null): array
    {
        if ($distributor !== null && ! $distributor->canAccessRegion((int) $customer->region_id)) {
            throw new AccessDeniedHttpException('لا تملك صلاحية الوصول أو التعامل مع بقالة خارج مناطق خط سيرك.');
        }

        self::reconcileCustomerOpeningBalance($customer);
        $customer->refresh();
        $customer->loadMissing(['region:id,name']);

        $requestedCurrency = isset($filters['currency']) && is_string($filters['currency'])
            ? strtoupper(trim($filters['currency']))
            : 'SAR';
        if (! in_array($requestedCurrency, ['SAR', 'YER'], true)) {
            $requestedCurrency = 'SAR';
        }

        $periodBaseQuery = CustomerLedgerEntry::query()
            ->where('customer_id', $customer->id);

        if (! empty($filters['from_date']) && is_string($filters['from_date'])) {
            $from = Carbon::parse($filters['from_date'], 'Asia/Aden')->startOfDay();
            $periodBaseQuery->where('created_at', '>=', $from);
        }

        if (! empty($filters['to_date']) && is_string($filters['to_date'])) {
            $to = Carbon::parse($filters['to_date'], 'Asia/Aden')->endOfDay();
            $periodBaseQuery->where('created_at', '<=', $to);
        }

        $sarSummaryQuery = (clone $periodBaseQuery)->where('account_currency_code', 'SAR');
        $yerSummaryQuery = (clone $periodBaseQuery)->where('account_currency_code', 'YER');

        $sarDebit = number_format((float) (clone $sarSummaryQuery)->sum('debit'), 2, '.', '');
        $sarCredit = number_format((float) (clone $sarSummaryQuery)->sum('credit'), 2, '.', '');
        $sarEntriesCount = (clone $sarSummaryQuery)->count();

        $yerDebit = number_format((float) (clone $yerSummaryQuery)->sum('debit'), 2, '.', '');
        $yerCredit = number_format((float) (clone $yerSummaryQuery)->sum('credit'), 2, '.', '');
        $yerEntriesCount = (clone $yerSummaryQuery)->count();

        $applyTypeFilter = static function ($query) use ($filters): void {
            if (! empty($filters['type']) && is_string($filters['type'])) {
                $type = strtolower(trim($filters['type']));
                if (in_array($type, ['invoice', 'payment', 'adjustment', 'opening_balance'], true)) {
                    $query->where('entry_type', $type);
                } elseif ($type === 'debit') {
                    $query->where('debit', '>', 0);
                } elseif ($type === 'credit') {
                    $query->where('credit', '>', 0);
                }
            }
        };

        $activeQuery = (clone $periodBaseQuery)->where('account_currency_code', $requestedCurrency);
        $applyTypeFilter($activeQuery);

        $perPage = isset($filters['per_page']) && (int) $filters['per_page'] > 0
            ? min(200, (int) $filters['per_page'])
            : 50;

        $paginator = $activeQuery
            ->orderByRaw("CASE WHEN entry_type = 'opening_balance' THEN 0 ELSE 1 END ASC")
            ->orderBy('id')
            ->paginate($perPage);

        $entries = $paginator->getCollection();
        self::hydrateLedgerEntriesRelations($entries);

        $otherCurrency = $requestedCurrency === 'SAR' ? 'YER' : 'SAR';
        $otherEntriesCount = $otherCurrency === 'YER' ? $yerEntriesCount : $sarEntriesCount;
        $otherEntries = collect();
        if ($otherEntriesCount > 0) {
            $otherQuery = (clone $periodBaseQuery)->where('account_currency_code', $otherCurrency);
            $applyTypeFilter($otherQuery);
            $otherEntries = $otherQuery
                ->orderByRaw("CASE WHEN entry_type = 'opening_balance' THEN 0 ELSE 1 END ASC")
                ->orderBy('id')
                ->limit(200)
                ->get();
            self::hydrateLedgerEntriesRelations($otherEntries);
        }

        $activeSummary = $requestedCurrency === 'YER'
            ? [
                'currency_code' => 'YER',
                'total_debit' => $yerDebit,
                'total_credit' => $yerCredit,
                'current_balance' => number_format((float) ($customer->balance_yer ?? 0), 2, '.', ''),
                'entries_count' => $paginator->total(),
            ]
            : [
                'currency_code' => 'SAR',
                'total_debit' => $sarDebit,
                'total_credit' => $sarCredit,
                'current_balance' => $customer->current_balance,
                'entries_count' => $paginator->total(),
            ];

        $sarResolvedEntries = $requestedCurrency === 'SAR'
            ? LedgerEntryResource::collection($entries)->resolve()
            : LedgerEntryResource::collection($otherEntries)->resolve();
        $yerResolvedEntries = $requestedCurrency === 'YER'
            ? LedgerEntryResource::collection($entries)->resolve()
            : LedgerEntryResource::collection($otherEntries)->resolve();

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
                'balance_sar' => $customer->current_balance,
                'balance_yer' => number_format((float) ($customer->balance_yer ?? 0), 2, '.', ''),
                'credit_limit' => $customer->credit_limit,
            ],
            'summary' => $activeSummary,
            'entries' => LedgerEntryResource::collection($entries)->resolve(),
            'ledgers' => [
                'SAR' => [
                    'currency_code' => 'SAR',
                    'summary' => [
                        'currency_code' => 'SAR',
                        'total_debit' => $sarDebit,
                        'total_credit' => $sarCredit,
                        'current_balance' => $customer->current_balance,
                        'entries_count' => $sarEntriesCount,
                    ],
                    'entries' => $sarResolvedEntries,
                ],
                'YER' => [
                    'currency_code' => 'YER',
                    'summary' => [
                        'currency_code' => 'YER',
                        'total_debit' => $yerDebit,
                        'total_credit' => $yerCredit,
                        'current_balance' => number_format((float) ($customer->balance_yer ?? 0), 2, '.', ''),
                        'entries_count' => $yerEntriesCount,
                    ],
                    'entries' => $yerResolvedEntries,
                ],
            ],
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

        $invoicesById = $invoiceIds->isNotEmpty()
            ? Invoice::query()
                ->whereIn('id', $invoiceIds)
                ->with([
                    'items.product',
                    'customer.region:id,name',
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
                    'distributor:id,name',
                    'invoice:id,invoice_number',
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
            } else {
                $entry->setAttribute('resolved_reference_number', null);
            }
        }
    }
}
