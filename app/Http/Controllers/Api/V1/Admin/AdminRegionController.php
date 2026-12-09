<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Classes\ApiResponseClass;
use App\Exceptions\DomainValidationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRegionRequest;
use App\Http\Requests\Admin\UpdateRegionRequest;
use App\Http\Resources\Admin\AdminRegionResource;
use App\Models\Region;
use App\Models\User;
use App\Services\Admin\AdminRegionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminRegionController extends Controller
{
    public function __construct(public AdminRegionService $regionService) {}

    public function index(): JsonResponse
    {
        $regions = $this->regionService->listRegions();

        return ApiResponseClass::sendResponse(
            AdminRegionResource::collection($regions),
            'تم جلب قائمة المناطق بنجاح.',
            200
        );
    }

    public function store(StoreRegionRequest $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $result = $this->regionService->create($admin, $request->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        $status = $result['created'] ? 201 : 200;
        $message = $result['created']
            ? 'تمت إضافة المنطقة بنجاح.'
            : 'المنطقة مسجلة مسبقاً.';

        return ApiResponseClass::sendResponse(
            new AdminRegionResource($result['region']),
            $message,
            $status
        );
    }

    public function update(UpdateRegionRequest $request, Region $region): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $updated = $this->regionService->update($admin, $region, $request->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        return ApiResponseClass::sendResponse(
            new AdminRegionResource($updated),
            'تم تحديث بيانات المنطقة بنجاح.',
            200
        );
    }

    public function toggle(Request $request, Region $region): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $updated = $this->regionService->toggle(
            $admin,
            $region,
            $request->input('device_created_at')
        );

        return ApiResponseClass::sendResponse(
            new AdminRegionResource($updated),
            $updated->is_active ? 'تم تفعيل المنطقة بنجاح.' : 'تم تعطيل المنطقة بنجاح.',
            200
        );
    }
}
