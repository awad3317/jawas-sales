<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Admin\AdminBootstrapService;
use App\Services\Admin\AdminDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminBootstrapController extends Controller
{
    public function __construct(
        public AdminBootstrapService $bootstrapService,
        public AdminDashboardService $dashboardService,
    ) {}

    /**
     * Return compact executive KPI dashboard metrics with exact per-currency breakdowns.
     */
    public function dashboard(): JsonResponse
    {
        return ApiResponseClass::sendResponse(
            $this->dashboardService->buildDashboardPayload(),
            'تم جلب مؤشرات لوحة الإدارة بنجاح.',
            200
        );
    }

    /**
     * Return full offline-first executive snapshot (KPIs, regions, distributors, recent activity).
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        return ApiResponseClass::sendResponse(
            $this->bootstrapService->buildPayload($admin),
            'تم تحديث بيانات لوحة الإدارة بنجاح.',
            200
        );
    }
}
