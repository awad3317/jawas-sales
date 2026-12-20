<?php

namespace App\Services\Admin;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\CycleCashBox;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SalesReturn;
use App\Models\SettlementCycle;
use App\Models\VanStock;
use App\Services\CurrencyExchangeService;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class AdminDashboardService
{
    public function __construct(
        public AdminRegionService $regionService,
        public AdminDistributorService $distributorService,
    ) {}

    /**
     * Build the dedicated `/api/v1/admin/dashboard` payload with exact per-currency KPIs
     * alongside legacy scalar KPI keys for backward compatibility.
     *
     * @return array<string, mixed>
     */
    public function buildDashboardPayload(): array
    {
        $now = now('Asia/Aden');
        $regions = $this->regionService->listRegions();
        $distributors = $this->distributorService->listDistributors();
        $kpis = $this->buildKpis($now, $regions, $distributors);
        $topDebtPerCurrency = $this->buildTopDebtorsByCurrency();
        $salesVsCollections7d = $this->buildSevenDaySalesVsCollections($now);

        return array_merge($kpis, [
            'synced_at' => $now->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'kpis' => $kpis,
            'total_debt_by_currency' => $topDebtPerCurrency['total_debt_by_currency'],
            'top_debtors_by_currency' => $topDebtPerCurrency['top_debtors_by_currency'],
            'other_debtors_by_currency' => $topDebtPerCurrency['other_debtors_by_currency'],
            'charts' => [
                'sales_vs_collections_7d' => $salesVsCollections7d,
                'top_debtors_by_currency' => $topDebtPerCurrency['top_debtors_by_currency'],
                'other_debtors_by_currency' => $topDebtPerCurrency['other_debtors_by_currency'],
                'total_debt_by_currency' => $topDebtPerCurrency['total_debt_by_currency'],
            ],
        ]);
    }

    /**
     * Compute aggregate & exact per-currency KPIs without cross-currency conversion distortion.
     *
     * @param  Collection<int, mixed>|null  $regions
     * @param  Collection<int, mixed>|null  $distributors
     * @return array<string, mixed>
     */
    public function buildKpis(
        CarbonInterface $now,
        ?Collection $regions = null,
        ?Collection $distributors = null
    ): array {
        $regions ??= $this->regionService->listRegions();
        $distributors ??= $this->distributorService->listDistributors();

        $appTimezone = (string) config('app.timezone', 'Asia/Aden');
        $todayStart = $now->copy()->startOfDay()->setTimezone($appTimezone);
        $todayEnd = $now->copy()->endOfDay()->setTimezone($appTimezone);

        // Single-pass today sales aggregate (both legacy base scalar and exact per-currency totals)
        $todaySalesRows = Invoice::query()
            ->selectRaw("COALESCE(NULLIF(currency_code, ''), 'SAR') as curr, COALESCE(SUM(grand_total_original), 0) as total_amount, COALESCE(SUM(grand_total_base), 0) as total_base")
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->groupBy('curr')
            ->get();

        $todaySalesYer = 0.0;
        $todaySalesRaw = [];
        foreach ($todaySalesRows as $row) {
            $todaySalesYer += (float) $row->total_base;
            $todaySalesRaw[(string) $row->curr] = $row->total_amount;
        }
        $todaySalesByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($todaySalesRaw);

        // Single-pass today collections aggregate (both legacy base scalar and exact per-currency totals)
        $todayCollectionsRows = Payment::query()
            ->selectRaw("CASE WHEN paid_amount IS NOT NULL AND COALESCE(paid_currency_code, '') != '' THEN paid_currency_code ELSE currency_code END as curr, COALESCE(SUM(COALESCE(paid_amount, amount_original)), 0) as total_amount, COALESCE(SUM(amount_base), 0) as total_base")
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->groupBy('curr')
            ->get();

        $todayCollectionsYer = 0.0;
        $todayCollectionsRaw = [];
        foreach ($todayCollectionsRows as $row) {
            $todayCollectionsYer += (float) $row->total_base;
            $todayCollectionsRaw[(string) $row->curr] = $row->total_amount;
        }
        $todayCollectionsByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($todayCollectionsRaw);

        $totalCustomerDebtYer = (float) Customer::query()
            ->where('is_active', true)
            ->where('current_balance', '>', 0)
            ->sum('current_balance');

        // Exact overall sales & cash collections in hand by currency
        $allSalesRaw = Invoice::query()
            ->selectRaw("COALESCE(NULLIF(currency_code, ''), 'SAR') as curr, COALESCE(SUM(grand_total_original), 0) as total_amount")
            ->groupBy('curr')
            ->pluck('total_amount', 'curr')
            ->all();
        $salesByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($allSalesRaw);

        $allCollectionsRaw = Payment::query()
            ->selectRaw("CASE WHEN paid_amount IS NOT NULL AND COALESCE(paid_currency_code, '') != '' THEN paid_currency_code ELSE currency_code END as curr, COALESCE(SUM(COALESCE(paid_amount, amount_original)), 0) as total_amount")
            ->groupBy('curr')
            ->pluck('total_amount', 'curr')
            ->all();
        $collectionsByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($allCollectionsRaw);

        // Sales returns aggregates per settlement type & currency
        $returnsAggRows = SalesReturn::query()
            ->selectRaw("settlement_type, COALESCE(NULLIF(currency_code, ''), 'SAR') as curr, COUNT(*) as cnt, COALESCE(SUM(total_amount), 0) as total_orig, COALESCE(SUM(total_amount_base), 0) as total_base")
            ->groupBy('settlement_type', 'curr')
            ->get();

        $creditRetMap = [];
        $cashRetMap = [];
        $totalRetMap = [];
        $returnsCount = 0;
        $creditReturnsBase = 0.0;
        $cashReturnsBase = 0.0;
        $totalReturnsBase = 0.0;

        foreach ($returnsAggRows as $retRow) {
            $curr = strtoupper(trim((string) $retRow->curr));
            $amt = round((float) $retRow->total_orig, 2);
            $base = round((float) $retRow->total_base, 2);
            $returnsCount += (int) $retRow->cnt;
            $totalRetMap[$curr] = round(($totalRetMap[$curr] ?? 0.0) + $amt, 2);
            $totalReturnsBase = round($totalReturnsBase + $base, 2);

            if ($retRow->settlement_type === 'cash') {
                $cashRetMap[$curr] = round(($cashRetMap[$curr] ?? 0.0) + $amt, 2);
                $cashReturnsBase = round($cashReturnsBase + $base, 2);
            } else {
                $creditRetMap[$curr] = round(($creditRetMap[$curr] ?? 0.0) + $amt, 2);
                $creditReturnsBase = round($creditReturnsBase + $base, 2);
            }
        }

        $creditReturnsByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($creditRetMap);
        $cashReturnsByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($cashRetMap);
        $totalReturnsByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($totalRetMap);

        $netSalesMap = $salesByCurrency;
        foreach ($totalReturnsByCurrency as $curr => $retAmt) {
            $netSalesMap[$curr] = round(($netSalesMap[$curr] ?? 0.0) - $retAmt, 2);
        }
        $netSalesByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($netSalesMap, true);

        $returnsSummary = [
            'returns_count' => $returnsCount,
            'credit_returns_by_currency' => $creditReturnsByCurrency,
            'cash_returns_by_currency' => $cashReturnsByCurrency,
            'total_returns_by_currency' => $totalReturnsByCurrency,
            'credit_returns_base' => $creditReturnsBase,
            'cash_returns_base' => $cashReturnsBase,
            'total_returns_base' => $totalReturnsBase,
        ];

        // Exact active market debt per currency account (where current_balance > 0)
        $marketDebtRaw = CustomerAccount::query()
            ->join('customers', 'customers.id', '=', 'customer_accounts.customer_id')
            ->where('customers.is_active', true)
            ->where('customer_accounts.is_active', true)
            ->where('customer_accounts.current_balance', '>', 0)
            ->selectRaw('customer_accounts.currency_code as curr, COALESCE(SUM(customer_accounts.current_balance), 0) as total_debt')
            ->groupBy('customer_accounts.currency_code')
            ->pluck('total_debt', 'curr')
            ->all();
        $marketDebtByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($marketDebtRaw);

        // Expected cash per currency from open cycles' physical CycleCashBox balances
        $openCycleIds = SettlementCycle::query()
            ->where('status', 'open')
            ->pluck('id')
            ->all();

        $expectedCashMap = [];
        if ($openCycleIds !== []) {
            $boxRows = CycleCashBox::query()
                ->whereIn('settlement_cycle_id', $openCycleIds)
                ->selectRaw('settlement_cycle_id, currency_code, COALESCE(SUM(expected_amount), 0) as total_expected')
                ->groupBy('settlement_cycle_id', 'currency_code')
                ->get();

            $cyclesWithBoxes = [];
            foreach ($boxRows as $row) {
                $cyclesWithBoxes[(int) $row->settlement_cycle_id] = true;
                $code = strtoupper(trim((string) $row->currency_code));
                if ($code !== '') {
                    $expectedCashMap[$code] = round(($expectedCashMap[$code] ?? 0.0) + (float) $row->total_expected, 2);
                }
            }

            // Fallback strictly for open cycles without any cycle_cash_boxes rows yet (e.g. legacy seeded cycle)
            $cyclesWithoutBoxes = array_values(array_diff($openCycleIds, array_keys($cyclesWithBoxes)));
            if ($cyclesWithoutBoxes !== []) {
                $legacyPayRows = Payment::query()
                    ->whereIn('settlement_cycle_id', $cyclesWithoutBoxes)
                    ->selectRaw("CASE WHEN paid_amount IS NOT NULL AND COALESCE(paid_currency_code, '') != '' THEN paid_currency_code ELSE currency_code END as curr, COALESCE(SUM(COALESCE(paid_amount, amount_original)), 0) as total_paid")
                    ->groupBy('curr')
                    ->get();
                foreach ($legacyPayRows as $row) {
                    $code = strtoupper(trim((string) $row->curr));
                    if ($code !== '') {
                        $expectedCashMap[$code] = round(($expectedCashMap[$code] ?? 0.0) + (float) $row->total_paid, 2);
                    }
                }

                $legacyCashRetRows = SalesReturn::query()
                    ->whereIn('cycle_id', $cyclesWithoutBoxes)
                    ->where('settlement_type', 'cash')
                    ->selectRaw("COALESCE(NULLIF(currency_code, ''), 'SAR') as curr, COALESCE(SUM(total_amount), 0) as total_ret")
                    ->groupBy('curr')
                    ->get();
                foreach ($legacyCashRetRows as $row) {
                    $code = strtoupper(trim((string) $row->curr));
                    if ($code !== '') {
                        $expectedCashMap[$code] = round(($expectedCashMap[$code] ?? 0.0) - (float) $row->total_ret, 2);
                    }
                }
            }
        }
        $expectedCashByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($expectedCashMap, true);

        // Remaining active van stock value grouped strictly by product.currency_code
        $activeVanStocks = VanStock::query()
            ->with('product:id,currency_code,units_per_carton,carton_price,small_unit_price')
            ->where('quantity_base_units', '>', 0)
            ->get(['id', 'product_id', 'quantity_base_units']);

        $stockValueMap = [];
        foreach ($activeVanStocks as $stock) {
            $product = $stock->product;
            if ($product === null) {
                continue;
            }
            $totalSmallUnits = (int) $stock->quantity_base_units;
            $unitsPerCarton = max(1, (int) $product->units_per_carton);
            $cartons = intdiv($totalSmallUnits, $unitsPerCarton);
            $smallUnits = $totalSmallUnits % $unitsPerCarton;
            $val = round(($cartons * (float) $product->carton_price) + ($smallUnits * (float) $product->small_unit_price), 2);
            if ($val < 0.01) {
                continue;
            }
            $curr = strtoupper(trim((string) ($product->currency_code ?: 'SAR')));
            $stockValueMap[$curr] = round(($stockValueMap[$curr] ?? 0.0) + $val, 2);
        }
        $remainingStockValueByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($stockValueMap);

        $activeCustomersCount = Customer::query()->where('is_active', true)->count();
        $activeProductsCount = Product::query()->where('is_active', true)->count();
        $redFlagAlertsCount = AuditLog::query()->where('is_red_flag', true)->count();
        $recentAuditLogsCount = AuditLog::query()->where('created_at', '>=', $now->copy()->subDays(7))->count();

        return [
            'today_sales_yer' => number_format(round($todaySalesYer, 2), 2, '.', ''),
            'today_collections_yer' => number_format(round($todayCollectionsYer, 2), 2, '.', ''),
            'total_customer_debt_yer' => number_format(round($totalCustomerDebtYer, 2), 2, '.', ''),
            'today_sales_by_currency' => $todaySalesByCurrency,
            'today_collections_by_currency' => $todayCollectionsByCurrency,
            'sales_by_currency' => $salesByCurrency,
            'net_sales_by_currency' => $netSalesByCurrency,
            'credit_returns_by_currency' => $creditReturnsByCurrency,
            'cash_returns_by_currency' => $cashReturnsByCurrency,
            'total_returns_by_currency' => $totalReturnsByCurrency,
            'returns_summary' => $returnsSummary,
            'collections_by_currency' => $collectionsByCurrency,
            'cash_collected_by_currency' => $collectionsByCurrency,
            'market_debt_by_currency' => $marketDebtByCurrency,
            'expected_cash_by_currency' => $expectedCashByCurrency,
            'remaining_stock_value_by_currency' => $remainingStockValueByCurrency,
            'open_cycles_count' => count($openCycleIds),
            'active_distributors_count' => $distributors->where('is_active', true)->count(),
            'total_distributors_count' => $distributors->count(),
            'active_regions_count' => $regions->where('is_active', true)->count(),
            'total_regions_count' => $regions->count(),
            'total_customers_count' => $activeCustomersCount,
            'active_products_count' => $activeProductsCount,
            'unreviewed_alerts_count' => $redFlagAlertsCount,
            'recent_audit_logs_count' => $recentAuditLogsCount,
        ];
    }

    /**
     * Build per-currency top 5 debtors with exact native balances and within-currency share percentages.
     *
     * @return array{
     *     top_debtors_by_currency: array<string, list<array<string, mixed>>>,
     *     other_debtors_by_currency: array<string, array{customers_count: int, balance: float, total_debt: float, share_percent: float}>,
     *     total_debt_by_currency: array<string, float>
     * }
     */
    public function buildTopDebtorsByCurrency(): array
    {
        $rows = CustomerAccount::query()
            ->join('customers', 'customers.id', '=', 'customer_accounts.customer_id')
            ->leftJoin('regions', 'regions.id', '=', 'customers.region_id')
            ->where('customers.is_active', true)
            ->where('customer_accounts.is_active', true)
            ->where('customer_accounts.current_balance', '>', 0)
            ->orderByDesc('customer_accounts.current_balance')
            ->orderBy('customers.id')
            ->get([
                'customer_accounts.customer_id',
                'customer_accounts.currency_code',
                'customer_accounts.current_balance',
                'customers.name as customer_name',
                'customers.phone as customer_phone',
                'customers.region_id',
                'regions.name as region_name',
            ]);

        $groupedRows = [];
        $rawTotals = [];

        foreach ($rows as $row) {
            $code = strtoupper(trim((string) $row->currency_code));
            $bal = round((float) $row->current_balance, 2);
            if ($code === '' || $bal < 0.01) {
                continue;
            }
            $groupedRows[$code][] = $row;
            $rawTotals[$code] = round(($rawTotals[$code] ?? 0.0) + $bal, 2);
        }

        $totalDebtByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($rawTotals);
        $topDebtorsByCurrency = [];
        $otherDebtorsByCurrency = [];

        foreach ($totalDebtByCurrency as $code => $totalDebt) {
            $currencyRows = $groupedRows[$code] ?? [];
            if ($currencyRows === [] || $totalDebt < 0.01) {
                continue;
            }

            $topSlice = array_slice($currencyRows, 0, 5);
            $otherSlice = array_slice($currencyRows, 5);
            $items = [];

            foreach ($topSlice as $row) {
                $balance = round((float) $row->current_balance, 2);
                $regionName = $row->region_name !== null && trim((string) $row->region_name) !== ''
                    ? (string) $row->region_name
                    : 'غير محددة';

                $items[] = [
                    'id' => (int) $row->customer_id,
                    'customer_id' => (int) $row->customer_id,
                    'name' => (string) $row->customer_name,
                    'customer_name' => (string) $row->customer_name,
                    'phone' => Customer::formatLocalPhone($row->customer_phone),
                    'region_id' => $row->region_id !== null ? (int) $row->region_id : null,
                    'region_name' => $regionName,
                    'currency_code' => $code,
                    'balance' => $balance,
                    'total_debt' => $totalDebt,
                    'share_percent' => round(($balance / $totalDebt) * 100, 1),
                ];
            }

            if ($otherSlice === [] && $items !== []) {
                $lastIdx = count($items) - 1;
                $sumPrev = 0.0;
                for ($i = 0; $i < $lastIdx; $i++) {
                    $sumPrev += (float) $items[$i]['share_percent'];
                }
                $items[$lastIdx]['share_percent'] = round(max(0.0, 100.0 - $sumPrev), 1);
            } elseif ($otherSlice !== []) {
                $otherBalance = 0.0;
                foreach ($otherSlice as $otherRow) {
                    $otherBalance = round($otherBalance + round((float) $otherRow->current_balance, 2), 2);
                }
                $sumTop = array_sum(array_column($items, 'share_percent'));
                $otherDebtorsByCurrency[$code] = [
                    'customers_count' => count($otherSlice),
                    'balance' => $otherBalance,
                    'total_debt' => $totalDebt,
                    'share_percent' => round(max(0.0, 100.0 - $sumTop), 1),
                ];
            }

            $topDebtorsByCurrency[$code] = $items;
        }

        return [
            'top_debtors_by_currency' => $topDebtorsByCurrency,
            'other_debtors_by_currency' => $otherDebtorsByCurrency,
            'total_debt_by_currency' => $totalDebtByCurrency,
        ];
    }

    /**
     * Build a chronological 7-day Sales vs. Collections series in Asia/Aden calendar days
     * with exact per-currency maps (zero conversion).
     *
     * @return list<array<string, mixed>>
     */
    public function buildSevenDaySalesVsCollections(CarbonInterface $now): array
    {
        $sevenDaysStart = $now->copy()->subDays(6)->startOfDay();
        $todayEnd = $now->copy()->endOfDay();
        $appTimezone = (string) config('app.timezone', 'Asia/Aden');
        $queryStart = $sevenDaysStart->copy()->setTimezone($appTimezone);
        $queryEnd = $todayEnd->copy()->setTimezone($appTimezone);

        $invoicesWindow = Invoice::query()
            ->select(['created_at', 'currency_code', 'grand_total_original', 'grand_total_base'])
            ->whereBetween('created_at', [$queryStart, $queryEnd])
            ->get();

        $paymentsWindow = Payment::query()
            ->select(['created_at', 'paid_currency_code', 'currency_code', 'paid_amount', 'amount_original', 'amount_base'])
            ->whereBetween('created_at', [$queryStart, $queryEnd])
            ->get();

        $salesByDate = [];
        $salesByDateCurrency = [];
        foreach ($invoicesWindow as $invoice) {
            if ($invoice->created_at === null) {
                continue;
            }
            $dateKey = $invoice->created_at->copy()->setTimezone('Asia/Aden')->format('Y-m-d');
            $salesByDate[$dateKey] = ($salesByDate[$dateKey] ?? 0.0) + (float) $invoice->grand_total_base;
            $invCurr = strtoupper(trim((string) ($invoice->currency_code ?: 'SAR')));
            $salesByDateCurrency[$dateKey][$invCurr] = round(
                ($salesByDateCurrency[$dateKey][$invCurr] ?? 0.0) + (float) $invoice->grand_total_original,
                2
            );
        }

        $collectionsByDate = [];
        $collectionsByDateCurrency = [];
        foreach ($paymentsWindow as $payment) {
            if ($payment->created_at === null) {
                continue;
            }
            $dateKey = $payment->created_at->copy()->setTimezone('Asia/Aden')->format('Y-m-d');
            $collectionsByDate[$dateKey] = ($collectionsByDate[$dateKey] ?? 0.0) + (float) $payment->amount_base;
            $payCurr = strtoupper(trim((string) (
                $payment->paid_amount !== null && $payment->paid_currency_code
                    ? $payment->paid_currency_code
                    : ($payment->currency_code ?: 'YER')
            )));
            $payAmt = (float) ($payment->paid_amount ?? $payment->amount_original ?? 0.0);
            $collectionsByDateCurrency[$dateKey][$payCurr] = round(
                ($collectionsByDateCurrency[$dateKey][$payCurr] ?? 0.0) + $payAmt,
                2
            );
        }

        $arabicWeekdays = [
            0 => 'الأحد',
            1 => 'الإثنين',
            2 => 'الثلاثاء',
            3 => 'الأربعاء',
            4 => 'الخميس',
            5 => 'الجمعة',
            6 => 'السبت',
        ];

        $series = [];
        for ($offset = 6; $offset >= 0; $offset--) {
            $day = $now->copy()->subDays($offset);
            $dateStr = $day->format('Y-m-d');
            $weekday = $arabicWeekdays[$day->dayOfWeek] ?? $day->format('D');
            $shortDate = $day->format('d/m');

            $series[] = [
                'date' => $dateStr,
                'day_label' => $weekday.' '.$shortDate,
                'weekday_short' => $weekday,
                'short_date' => $shortDate,
                'sales_yer' => round($salesByDate[$dateStr] ?? 0.0, 2),
                'collections_yer' => round($collectionsByDate[$dateStr] ?? 0.0, 2),
                'sales_by_currency' => CurrencyExchangeService::normalizeCurrencyTotals($salesByDateCurrency[$dateStr] ?? []),
                'collections_by_currency' => CurrencyExchangeService::normalizeCurrencyTotals($collectionsByDateCurrency[$dateStr] ?? []),
            ];
        }

        return $series;
    }
}
