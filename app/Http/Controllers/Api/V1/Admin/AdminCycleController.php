<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Classes\ApiResponseClass;
use App\Exceptions\DomainValidationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CloseCycleRequest;
use App\Http\Requests\Admin\OpenCycleRequest;
use App\Models\Custody;
use App\Models\SettlementCycle;
use App\Models\User;
use App\Services\Admin\AdminCycleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminCycleController extends Controller
{
    public function __construct(public AdminCycleService $cycleService) {}

    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $statusFilter = is_string($status) && in_array($status, ['open', 'closed'], true) ? $status : null;
        $distributorId = $request->query('distributor_id');
        $distFilter = is_numeric($distributorId) ? (int) $distributorId : null;

        return ApiResponseClass::sendResponse(
            $this->cycleService->listCycles($statusFilter, $distFilter),
            'تم جلب دورات التصفية بنجاح.',
            200
        );
    }

    public function show(SettlementCycle $cycle): JsonResponse
    {
        return ApiResponseClass::sendResponse(
            $this->cycleService->getCycleAuditDetail($cycle),
            'تم جلب كشف مراجعة الدورة بنجاح.',
            200
        );
    }

    public function open(OpenCycleRequest $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $result = $this->cycleService->openCycle($admin, $request->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        $status = $result['created'] ? 201 : 200;
        $message = $result['created']
            ? 'تم فتح دورة التصفية الجديدة بنجاح.'
            : 'دورة التصفية مسجلة مسبقاً.';

        return ApiResponseClass::sendResponse($result['cycle'], $message, $status);
    }

    public function close(CloseCycleRequest $request, SettlementCycle $cycle): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $detail = $this->cycleService->closeCycle($admin, $cycle, $request->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        $message = isset($detail['opened_cycle'])
            ? 'تم اعتماد التصفية وإغلاق الدورة وفتح الدورة الجديدة بالبضاعة المرحّلة بنجاح.'
            : 'تم اعتماد التصفية وإغلاق الدورة بنجاح.';

        return ApiResponseClass::sendResponse(
            $detail,
            $message,
            200
        );
    }

    public function custodyPhoto(Custody $custody): BinaryFileResponse|JsonResponse
    {
        $path = $custody->paper_photo_path;
        if (! is_string($path) || trim($path) === '' || ! Storage::disk('local')->exists($path)) {
            return ApiResponseClass::sendError('صورة الفاتورة الورقية غير متوفرة في التخزين.', [], 404);
        }

        return response()->file(
            Storage::disk('local')->path($path),
            [
                'Cache-Control' => 'private, max-age=3600',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
