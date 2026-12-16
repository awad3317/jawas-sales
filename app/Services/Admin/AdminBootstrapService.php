<?php

namespace App\Services\Admin;

use App\Http\Resources\Admin\AdminAuditLogResource;
use App\Http\Resources\Admin\AdminCurrencyResource;
use App\Http\Resources\Admin\AdminCustomerResource;
use App\Http\Resources\Admin\AdminDistributorResource;
use App\Http\Resources\Admin\AdminProductResource;
use App\Http\Resources\Admin\AdminProfileResource;
use App\Http\Resources\Admin\AdminRegionResource;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Custody;
use App\Models\Customer;
use App\Models\CycleCashBox;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\User;
use App\Services\CurrencyExchangeService;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class AdminBootstrapService
{
    public function __construct(
        public AdminRegionService $regionService,
        public AdminDistributorService $distributorService,
        public AdminProductService $productService,
        public AdminCurrencyService $currencyService,
        public AdminCycleService $cycleService,
        public AdminCustomerService $customerService,
        public AdminTransactionService $transactionService,
        public AdminAuditLogService $auditLogService,
        public ?AdminDashboardService $dashboardService = null,
    ) {
        $this->dashboardService ??= app(AdminDashboardService::class);
    }

    /**
     * Alias for controller/service consumers requesting the Admin offline snapshot.
     *
     * @return array<string, mixed>
     */
    public function getSnapshot(User $admin): array
    {
        return $this->buildPayload($admin);
    }

    /**
     * Build the complete offline-first snapshot for the Admin PWA with constant O(1) queries.
     *
     * @return array<string, mixed>
     */
    public function buildPayload(User $admin): array
    {
        $now = now('Asia/Aden');

        $regions = $this->regionService->listRegions();
        $distributors = $this->distributorService->listDistributors();
        $kpis = $this->dashboardService->buildKpis($now, $regions, $distributors);
        $totalCustomerDebt = (float) ($kpis['total_customer_debt_yer'] ?? 0.0);

        $recentActivity = AuditLog::query()
            ->with('user:id,name,role')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $salesVsCollections7d = $this->buildSevenDaySalesVsCollections($now);
        $debtByRegion = $this->buildDebtByRegion($regions);
        $topDebtBreakdown = $this->buildTopDebtCustomers($totalCustomerDebt);
        $longestOpenCycles = $this->buildLongestOpenCycles($now, $regions);
        $recentInvoices = $this->transactionService->getBootstrapInvoices(40);
        $recentPayments = $this->transactionService->getBootstrapPayments(40);
        $auditLogs = $this->auditLogService->getBootstrapLogs(50);

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name']);
        $products = $this->productService->listProducts();
        $currencies = $this->currencyService->listCurrencies();
        $settlementCycles = $this->cycleService->listBootstrapCycles();
        $customers = $this->customerService->listCustomers();

        return [
            'admin' => (new AdminProfileResource($admin))->resolve(),
            'synced_at' => $now->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'kpis' => $kpis,
            'charts' => [
                'sales_vs_collections_7d' => $salesVsCollections7d,
                'debt_by_region' => $debtByRegion,
                'top_debt_customers' => $topDebtBreakdown['top_debt_customers'],
                'other_debt_summary' => $topDebtBreakdown['other_debt_summary'],
            ],
            'longest_open_cycles' => $longestOpenCycles,
            'recent_invoices' => $recentInvoices,
            'recent_payments' => $recentPayments,
            'categories' => $categories->map(static fn (Category $cat): array => [
                'id' => (int) $cat->id,
                'name' => (string) $cat->name,
            ])->values()->all(),
            'customers' => AdminCustomerResource::collection($customers)->resolve(),
            'products' => AdminProductResource::collection($products)->resolve(),
            'currencies' => AdminCurrencyResource::collection($currencies)->resolve(),
            'settlement_cycles' => $settlementCycles,
            'regions' => AdminRegionResource::collection($regions)->resolve(),
            'distributors' => AdminDistributorResource::collection($distributors)->resolve(),
            'recent_activity' => AdminAuditLogResource::collection($recentActivity)->resolve(),
            'audit_logs' => $auditLogs,
        ];
    }

    /**
     * Build a chronological 7-day Sales vs. Collections series in Asia/Aden calendar days.
     *
     * @return list<array<string, mixed>>
     */
    protected function buildSevenDaySalesVsCollections(CarbonInterface $now): array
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

    /**
     * Aggregate active customer positive debt across regions sorted highest-first.
     *
     * @param  Collection<int, Region>  $regions
     * @return list<array<string, mixed>>
     */
    protected function buildDebtByRegion($regions): array
    {
        $regionMap = $regions->keyBy('id');

        $rows = Customer::query()
            ->selectRaw('region_id, SUM(current_balance) as total_debt, COUNT(*) as customers_count')
            ->where('is_active', true)
            ->where('current_balance', '>', 0)
            ->groupBy('region_id')
            ->get();

        $totalDebt = 0.0;
        $prepared = [];

        foreach ($rows as $row) {
            $debt = round((float) $row->total_debt, 2);
            if ($debt <= 0) {
                continue;
            }

            $regionId = (int) $row->region_id;
            $regionModel = $regionMap->get($regionId);
            if ($regionModel !== null && ! $regionModel->is_active) {
                continue;
            }

            $totalDebt += $debt;
            $prepared[] = [
                'region_id' => $regionId,
                'region_name' => $regionModel?->name ?? 'غير محددة',
                'total_debt_yer' => $debt,
                'customers_with_debt_count' => (int) $row->customers_count,
            ];
        }

        usort($prepared, static fn (array $a, array $b): int => $b['total_debt_yer'] <=> $a['total_debt_yer']);

        return array_map(static function (array $item) use ($totalDebt): array {
            $item['percentage'] = $totalDebt > 0
                ? round(($item['total_debt_yer'] / $totalDebt) * 100, 1)
                : 0.0;

            return $item;
        }, $prepared);
    }

    /**
     * Load the top 5 most indebted active stores plus aggregated summary of remaining stores.
     *
     * @return array{
     *     top_debt_customers: list<array<string, mixed>>,
     *     other_debt_summary: array{customers_count: int, total_debt_yer: float, percentage: float}
     * }
     */
    protected function buildTopDebtCustomers(float $totalCustomerDebt): array
    {
        $topFive = Customer::query()
            ->with([
                'region:id,name',
                'accounts' => fn ($q) => $q->where('current_balance', '>', 0)->orderBy('id'),
            ])
            ->where('is_active', true)
            ->where('current_balance', '>', 0)
            ->orderByDesc('current_balance')
            ->orderBy('id')
            ->limit(5)
            ->get(['id', 'name', 'phone', 'region_id', 'current_balance']);

        $topDebtCustomers = $topFive->map(static function (Customer $customer) use ($totalCustomerDebt): array {
            $balance = round((float) $customer->current_balance, 2);
            $accMap = [];
            if ($customer->relationLoaded('accounts')) {
                foreach ($customer->accounts as $acc) {
                    $accMap[strtoupper(trim((string) $acc->currency_code))] = round((float) $acc->current_balance, 2);
                }
            }
            $debtByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($accMap);

            return [
                'customer_id' => (int) $customer->id,
                'customer_name' => (string) $customer->name,
                'phone' => Customer::formatLocalPhone($customer->phone),
                'region_id' => $customer->region_id !== null ? (int) $customer->region_id : null,
                'region_name' => $customer->region?->name ?? 'غير محددة',
                'current_balance' => $balance,
                'debt_by_currency' => $debtByCurrency,
                'percentage' => $totalCustomerDebt > 0
                    ? round(($balance / $totalCustomerDebt) * 100, 1)
                    : 0.0,
            ];
        })->values()->all();

        $topIds = $topFive->pluck('id')->all();
        $otherCustomersCount = 0;
        $otherDebtYer = 0.0;

        if (count($topIds) === 5) {
            $otherAgg = Customer::query()
                ->selectRaw('COUNT(*) as cnt, SUM(current_balance) as total_debt')
                ->where('is_active', true)
                ->where('current_balance', '>', 0)
                ->whereNotIn('id', $topIds)
                ->first();

            $otherCustomersCount = (int) ($otherAgg?->cnt ?? 0);
            $otherDebtYer = round((float) ($otherAgg?->total_debt ?? 0.0), 2);
        }

        return [
            'top_debt_customers' => $topDebtCustomers,
            'other_debt_summary' => [
                'customers_count' => $otherCustomersCount,
                'total_debt_yer' => $otherDebtYer,
                'percentage' => $totalCustomerDebt > 0 && $otherDebtYer > 0
                    ? round(($otherDebtYer / $totalCustomerDebt) * 100, 1)
                    : 0.0,
            ],
        ];
    }

    /**
     * Load all currently open settlement cycles sorted oldest opened_at first with zero N+1 queries.
     *
     * @param  Collection<int, Region>  $regions
     * @return list<array<string, mixed>>
     */
    protected function buildLongestOpenCycles(CarbonInterface $now, $regions): array
    {
        $openCycles = SettlementCycle::query()
            ->with([
                'distributor:id,name,phone,region_id',
                'distributor.assignedRegions:id,name',
            ])
            ->where('status', 'open')
            ->orderBy('opened_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        if ($openCycles->isEmpty()) {
            return [];
        }

        $openCycleIds = $openCycles->pluck('id')->all();
        $regionMap = $regions->keyBy('id');

        $custodyCounts = Custody::query()
            ->selectRaw('settlement_cycle_id, COUNT(*) as cnt')
            ->whereIn('settlement_cycle_id', $openCycleIds)
            ->groupBy('settlement_cycle_id')
            ->pluck('cnt', 'settlement_cycle_id');

        $invoiceAggregates = Invoice::query()
            ->selectRaw('settlement_cycle_id, COUNT(*) as cnt, SUM(grand_total_base) as total_sales')
            ->whereIn('settlement_cycle_id', $openCycleIds)
            ->groupBy('settlement_cycle_id')
            ->get()
            ->keyBy('settlement_cycle_id');

        $paymentTotals = Payment::query()
            ->selectRaw('settlement_cycle_id, SUM(amount_base) as total_collections')
            ->whereIn('settlement_cycle_id', $openCycleIds)
            ->groupBy('settlement_cycle_id')
            ->pluck('total_collections', 'settlement_cycle_id');

        $invoiceByCycleCurr = Invoice::query()
            ->selectRaw("settlement_cycle_id, COALESCE(NULLIF(currency_code, ''), 'SAR') as curr, COALESCE(SUM(grand_total_original), 0) as total_sales")
            ->whereIn('settlement_cycle_id', $openCycleIds)
            ->groupBy('settlement_cycle_id', 'curr')
            ->get()
            ->groupBy('settlement_cycle_id');

        $paymentByCycleCurr = Payment::query()
            ->selectRaw("settlement_cycle_id, CASE WHEN paid_amount IS NOT NULL AND COALESCE(paid_currency_code, '') != '' THEN paid_currency_code ELSE currency_code END as curr, COALESCE(SUM(COALESCE(paid_amount, amount_original)), 0) as total_paid")
            ->whereIn('settlement_cycle_id', $openCycleIds)
            ->groupBy('settlement_cycle_id', 'curr')
            ->get()
            ->groupBy('settlement_cycle_id');

        $cashBoxesByCycle = CycleCashBox::query()
            ->whereIn('settlement_cycle_id', $openCycleIds)
            ->get()
            ->groupBy('settlement_cycle_id');

        return $openCycles->map(function (SettlementCycle $cycle) use (
            $now,
            $regionMap,
            $custodyCounts,
            $invoiceAggregates,
            $paymentTotals,
            $invoiceByCycleCurr,
            $paymentByCycleCurr,
            $cashBoxesByCycle,
        ): array {
            $distributor = $cycle->distributor;

            $assignedRegionNames = [];
            if ($distributor !== null && $distributor->relationLoaded('assignedRegions')) {
                $assignedRegionNames = $distributor->assignedRegions
                    ->sortBy('name')
                    ->pluck('name')
                    ->values()
                    ->all();
            }
            if ($assignedRegionNames === [] && $distributor?->region_id !== null) {
                $fallbackRegion = $regionMap->get((int) $distributor->region_id);
                if ($fallbackRegion !== null) {
                    $assignedRegionNames = [$fallbackRegion->name];
                }
            }

            $openedAtAden = ($cycle->opened_at ?? $now)->copy()->setTimezone('Asia/Aden');
            $totalHoursOpen = $openedAtAden->lessThanOrEqualTo($now)
                ? max(0, (int) floor($openedAtAden->diffInHours($now, true)))
                : 0;
            $daysOpen = intdiv($totalHoursOpen, 24);
            $hoursOpen = $totalHoursOpen % 24;
            $severity = $daysOpen >= 5 ? 'danger' : ($daysOpen >= 2 ? 'warning' : 'normal');

            $invoiceStats = $invoiceAggregates->get($cycle->id);

            $salesMap = [];
            foreach ($invoiceByCycleCurr->get($cycle->id, collect()) as $row) {
                $salesMap[(string) $row->curr] = (float) $row->total_sales;
            }
            $salesByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($salesMap);

            $collectionsMap = [];
            foreach ($paymentByCycleCurr->get($cycle->id, collect()) as $row) {
                $collectionsMap[(string) $row->curr] = (float) $row->total_paid;
            }
            $collectionsByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($collectionsMap);

            $boxRows = $cashBoxesByCycle->get($cycle->id, collect());
            $expectedMap = [];
            foreach ($boxRows as $box) {
                $expectedMap[(string) $box->currency_code] = (float) $box->expected_amount;
            }
            $expectedCashByCurrency = $boxRows->isNotEmpty()
                ? CurrencyExchangeService::normalizeCurrencyTotals($expectedMap)
                : $collectionsByCurrency;

            return [
                'cycle_id' => (int) $cycle->id,
                'distributor_id' => (int) $cycle->distributor_id,
                'distributor_name' => $distributor?->name ?? 'موزع غير معروف',
                'distributor_phone' => Customer::formatLocalPhone($distributor?->phone),
                'regions' => $assignedRegionNames,
                'opened_at' => $openedAtAden->toIso8601String(),
                'days_open' => $daysOpen,
                'hours_open' => $hoursOpen,
                'total_hours_open' => $totalHoursOpen,
                'severity' => $severity,
                'custodies_count' => (int) ($custodyCounts->get($cycle->id) ?? 0),
                'invoices_count' => (int) ($invoiceStats?->cnt ?? 0),
                'total_sales_yer' => round((float) ($invoiceStats?->total_sales ?? 0.0), 2),
                'total_collections_yer' => round((float) ($paymentTotals->get($cycle->id) ?? 0.0), 2),
                'sales_by_currency' => $salesByCurrency,
                'collections_by_currency' => $collectionsByCurrency,
                'expected_cash_by_currency' => $expectedCashByCurrency,
            ];
        })->values()->all();
    }
}
