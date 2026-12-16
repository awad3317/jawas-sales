<?php

namespace App\Http\Controllers\Api\V1\Distributor;

use App\Classes\ApiResponseClass;
use App\Exceptions\DomainValidationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Distributor\StoreCustodyRequest;
use App\Http\Resources\Distributor\CustodyResource;
use App\Models\User;
use App\Services\Distributor\CustodyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class CustodyController extends Controller
{
    public function __construct(public CustodyService $custodyService) {}

    /**
     * Return all custodies belonging to the authenticated distributor, latest first.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        $custodies = $this->custodyService->listDistributorCustodies($distributor);

        return ApiResponseClass::sendResponse(
            CustodyResource::collection($custodies),
            'تم جلب سجل العهد بنجاح.',
            200
        );
    }

    /**
     * Receive and lock a new custody record with paper invoice photo and van stock updates.
     */
    public function store(StoreCustodyRequest $request): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        try {
            $result = $this->custodyService->receiveCustody(
                $distributor,
                $request->validated(),
                $request->file('paper_photo')
            );
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError(
                $e->domainMessage,
                $e->errors(),
                422
            );
        } catch (Throwable $e) {
            ApiResponseClass::throw($e, 'حدث خطأ أثناء حفظ العهدة، يرجى المحاولة لاحقاً.');
        }

        if (! $result['success']) {
            if (! empty($result['validation_errors'])) {
                return ApiResponseClass::sendValidationError(
                    $result['message'],
                    $result['validation_errors'],
                    $result['status']
                );
            }

            return ApiResponseClass::sendError($result['message'], [], $result['status']);
        }

        return ApiResponseClass::sendResponse(
            $result['resource'],
            $result['message'],
            $result['status']
        );
    }
}
