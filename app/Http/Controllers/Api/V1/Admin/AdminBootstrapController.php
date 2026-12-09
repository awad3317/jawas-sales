<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Admin\AdminBootstrapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminBootstrapController extends Controller
{
    public function __construct(public AdminBootstrapService $bootstrapService) {}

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
