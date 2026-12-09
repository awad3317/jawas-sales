<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminSyncRequest;
use App\Models\User;
use App\Services\Admin\AdminSyncService;
use Illuminate\Http\JsonResponse;

class AdminSyncController extends Controller
{
    public function __construct(public AdminSyncService $syncService) {}

    /**
     * Execute offline-queued admin operations with strict UUID idempotency.
     */
    public function store(AdminSyncRequest $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $result = $this->syncService->processBatch($admin, $request->validated());

        return ApiResponseClass::sendResponse(
            $result,
            'تمت معالجة دفعة مزامنة الإدارة بنجاح.',
            200
        );
    }
}
