<?php

namespace App\Services\Admin;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\CycleCashBox;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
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

        return array_merge($kpis, [
            'synced_at' => $now->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'kpis' => $kpis,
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

        // Today scalars (preserved for existing contracts)
        $todaySalesYer = (float) Invoice::query()
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->sum('grand_total_base');

        $todayCollectionsYer = (float) Payment::query()
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->sum('amount_base');

        $totalCustomerDebtYer = (float) Customer::query()
            ->where('is_active', true)
            ->where('current_balance', '>', 0)
            ->sum('current_balance');

        // Exact today sales & collections by currency
        $todaySalesRaw = Invoice::query()
            ->selectRaw("COALESCE(NULLIF(currency_code, ''), 'SAR') as curr, COALESCE(SUM(grand_total_original), 0) as total_amount")
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->groupBy('curr')
            ->pluck('total_amount', 'curr')
            ->all();
        $todaySalesByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($todaySalesRaw);

        $todayCollectionsRaw = Payment::query()
            ->selectRaw("CASE WHEN paid_amount IS NOT NULL AND COALESCE(paid_currency_code, '') != '' THEN paid_currency_code ELSE currency_code END as curr, COALESCE(SUM(COALESCE(paid_amount, amount_original)), 0) as total_amount")
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->groupBy('curr')
            ->pluck('total_amount', 'curr')
            ->all();
        $todayCollectionsByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($todayCollectionsRaw);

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
            }
        }
        $expectedCashByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($expectedCashMap);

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
}
