<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Classes\ApiResponseClass;
use App\Exceptions\DomainValidationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignDistributorRegionsRequest;
use App\Http\Requests\Admin\StoreDistributorClearanceRequest;
use App\Http\Requests\Admin\StoreDistributorRequest;
use App\Http\Requests\Admin\UpdateDistributorRequest;
use App\Http\Resources\Admin\AdminDistributorResource;
use App\Models\DistributorProductClearance;
use App\Models\User;
use App\Services\Admin\AdminDistributorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminDistributorController extends Controller
{
    public function __construct(public AdminDistributorService $distributorService) {}

    public function index(): JsonResponse
    {
        $distributors = $this->distributorService->listDistributors();

        return ApiResponseClass::sendResponse(
            AdminDistributorResource::collection($distributors),
            'تم جلب قائمة الموزعين بنجاح.',
            200
        );
    }

    public function store(StoreDistributorRequest $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $result = $this->distributorService->create($admin, $request->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        $status = $result['created'] ? 201 : 200;
        $message = $result['created']
            ? 'تم إنشاء حساب الموزع بنجاح.'
            : 'الموزع مسجل مسبقاً.';

        return ApiResponseClass::sendResponse(
            new AdminDistributorResource($result['distributor']),
            $message,
            $status
        );
    }

    public function update(UpdateDistributorRequest $request, User $distributor): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $updated = $this->distributorService->update($admin, $distributor, $request->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        return ApiResponseClass::sendResponse(
            new AdminDistributorResource($updated),
            'تم تحديث بيانات الموزع بنجاح.',
            200
        );
    }

    public function toggle(Request $request, User $distributor): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $updated = $this->distributorService->toggle(
                $admin,
                $distributor,
                $request->input('device_created_at')
            );
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        return ApiResponseClass::sendResponse(
            new AdminDistributorResource($updated),
            $updated->is_active ? 'تم تفعيل حساب الموزع بنجاح.' : 'تم تعطيل حساب الموزع وإيقاف جلساته بنجاح.',
            200
        );
    }

    public function assignRegions(AssignDistributorRegionsRequest $request, User $distributor): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $validated = $request->validated();

        try {
            $updated = $this->distributorService->assignRegions(
                $admin,
                $distributor,
                $validated['region_ids'],
                $validated['device_created_at'] ?? null
            );
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        return ApiResponseClass::sendResponse(
            new AdminDistributorResource($updated),
            'تم تحديث مناطق خط سير الموزع بنجاح.',
            200
        );
    }

    public function resetDevice(Request $request, User $distributor): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $updated = $this->distributorService->resetDevice(
                $admin,
                $distributor,
                $request->input('device_created_at')
            );
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        return ApiResponseClass::sendResponse(
            new AdminDistributorResource($updated),
            'تم تصفير قفل الجهاز وسحب جلسات الدخول السابقة بنجاح.',
            200
        );
    }

    public function profile(User $distributor): JsonResponse
    {
        try {
            $profile = $this->distributorService->getProfile($distributor);
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        return ApiResponseClass::sendResponse(
            $profile,
            'تم جلب الملف التشغيلي والمالي للموزع بنجاح.',
            200
        );
    }

    public function storeClearance(StoreDistributorClearanceRequest $request, User $distributor): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $clearance = $this->distributorService->createDistributorClearance($admin, $distributor, $request->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        return ApiResponseClass::sendResponse(
            $clearance,
            'تم تفعيل سعر التصفية الخاص للموزع بنجاح.',
            201
        );
    }

    public function destroyClearance(Request $request, User $distributor, DistributorProductClearance $clearance): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $result = $this->distributorService->deactivateDistributorClearance($admin, $distributor, $clearance);
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        return ApiResponseClass::sendResponse(
            $result,
            'تم إلغاء عرض التصفية الخاص بالموزع بنجاح.',
            200
        );
    }
}
