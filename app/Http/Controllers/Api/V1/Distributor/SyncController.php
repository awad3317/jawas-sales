<?php

namespace App\Http\Controllers\Api\V1\Distributor;

use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use App\Http\Requests\Distributor\SyncBatchRequest;
use App\Models\User;
use App\Services\SyncService;
use Illuminate\Http\JsonResponse;
use Throwable;

class SyncController extends Controller
{
    public function __construct(public SyncService $syncService) {}

    /**
     * Flush an entire offline IndexedDB outbox batch in strict dependency order with per-item isolation.
     */
    public function store(SyncBatchRequest $request): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        try {
            $result = $this->syncService->processBatch($distributor, $request->validated());
        } catch (Throwable $e) {
            ApiResponseClass::throw($e, 'حدث خطأ غير متوقع أثناء معالجة دفعة المزامنة.');
        }

        $hasFailures = ((int) ($result['summary']['failed'] ?? 0)) > 0;
        $message = $hasFailures
            ? 'تمت المزامنة مع وجود عمليات تتطلب المراجعة.'
            : 'تمت المزامنة بنجاح.';

        return ApiResponseClass::sendResponse($result, $message, 200);
    }
}
