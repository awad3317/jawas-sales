<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use App\Services\Admin\AdminAuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminAuditLogController extends Controller
{
    public function __construct(public AdminAuditLogService $auditLogService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only([
            'search',
            'action',
            'severity',
            'user_id',
            'date_from',
            'date_to',
            'per_page',
            'page',
        ]);

        return ApiResponseClass::sendResponse(
            $this->auditLogService->listAuditLogs($filters),
            'تم جلب سجل التدقيق والتنبيهات بنجاح.',
            200
        );
    }
}
