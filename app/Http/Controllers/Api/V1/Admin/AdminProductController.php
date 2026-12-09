<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Classes\ApiResponseClass;
use App\Exceptions\DomainValidationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Http\Resources\Admin\AdminProductResource;
use App\Models\Product;
use App\Models\User;
use App\Services\Admin\AdminProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminProductController extends Controller
{
    public function __construct(public AdminProductService $productService) {}

    public function index(): JsonResponse
    {
        $products = $this->productService->listProducts();

        return ApiResponseClass::sendResponse(
            AdminProductResource::collection($products),
            'تم جلب قائمة المنتجات بنجاح.',
            200
        );
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $result = $this->productService->create($admin, $request->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        $status = $result['created'] ? 201 : 200;
        $message = $result['created']
            ? 'تمت إضافة المنتج بنجاح.'
            : 'المنتج مسجل مسبقاً.';

        return ApiResponseClass::sendResponse(
            new AdminProductResource($result['product']),
            $message,
            $status
        );
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $updated = $this->productService->update($admin, $product, $request->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        return ApiResponseClass::sendResponse(
            new AdminProductResource($updated),
            'تم تحديث بيانات وأسعار المنتج بنجاح.',
            200
        );
    }

    public function toggle(Request $request, Product $product): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $updated = $this->productService->toggle(
            $admin,
            $product,
            $request->input('device_created_at')
        );

        return ApiResponseClass::sendResponse(
            new AdminProductResource($updated),
            $updated->is_active ? 'تم تفعيل المنتج بنجاح.' : 'تم تعطيل المنتج بنجاح.',
            200
        );
    }
}
