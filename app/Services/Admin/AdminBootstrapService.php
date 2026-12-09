<?php

namespace App\Services\Admin;

use App\Http\Resources\Admin\AdminAuditLogResource;
use App\Http\Resources\Admin\AdminDistributorResource;
use App\Http\Resources\Admin\AdminProfileResource;
use App\Http\Resources\Admin\AdminRegionResource;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SettlementCycle;
use App\Models\User;

class AdminBootstrapService
{
    public function __construct(
        public AdminRegionService $regionService,
        public AdminDistributorService $distributorService,
    ) {}

    /**
     * Build the complete offline-first snapshot for the Admin PWA with constant O(1) queries.
     *
     * @return array<string, mixed>
     */
    public function buildPayload(User $admin): array
    {
        $now = now('Asia/Aden');
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();

        $todaySales = (float) Invoice::query()
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->sum('grand_total_base');

        $todayCollections = (float) Payment::query()
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->sum('amount_base');

        $totalCustomerDebt = (float) Customer::query()
            ->where('is_active', true)
            ->where('current_balance', '>', 0)
            ->sum('current_balance');

        $openCyclesCount = SettlementCycle::query()
            ->where('status', 'open')
            ->count();

        $activeCustomersCount = Customer::query()
            ->where('is_active', true)
            ->count();

        $activeProductsCount = Product::query()
            ->where('is_active', true)
            ->count();

        $regions = $this->regionService->listRegions();
        $distributors = $this->distributorService->listDistributors();

        $activeRegionsCount = $regions->where('is_active', true)->count();
        $activeDistributorsCount = $distributors->where('is_active', true)->count();

        $redFlagAlertsCount = AuditLog::query()
            ->where('is_red_flag', true)
            ->count();

        $recentAuditLogsCount = AuditLog::query()
            ->where('created_at', '>=', $now->copy()->subDays(7))
            ->count();

        $recentActivity = AuditLog::query()
            ->with('user:id,name,role')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return [
            'admin' => (new AdminProfileResource($admin))->resolve(),
            'synced_at' => $now->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'kpis' => [
                'today_sales_yer' => number_format(round($todaySales, 2), 2, '.', ''),
                'today_collections_yer' => number_format(round($todayCollections, 2), 2, '.', ''),
                'total_customer_debt_yer' => number_format(round($totalCustomerDebt, 2), 2, '.', ''),
                'open_cycles_count' => $openCyclesCount,
                'active_distributors_count' => $activeDistributorsCount,
                'total_distributors_count' => $distributors->count(),
                'active_regions_count' => $activeRegionsCount,
                'total_regions_count' => $regions->count(),
                'total_customers_count' => $activeCustomersCount,
                'active_products_count' => $activeProductsCount,
                'unreviewed_alerts_count' => $redFlagAlertsCount,
                'recent_audit_logs_count' => $recentAuditLogsCount,
            ],
            'regions' => AdminRegionResource::collection($regions)->resolve(),
            'distributors' => AdminDistributorResource::collection($distributors)->resolve(),
            'recent_activity' => AdminAuditLogResource::collection($recentActivity)->resolve(),
        ];
    }
}
