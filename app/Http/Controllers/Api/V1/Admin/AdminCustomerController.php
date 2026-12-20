<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Classes\ApiResponseClass;
use App\Exceptions\DomainValidationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OpenCustomerAccountRequest;
use App\Http\Requests\Admin\StoreAdminCustomerRequest;
use App\Http\Requests\Admin\StoreOfficePaymentRequest;
use App\Http\Requests\Admin\UpdateAdminCustomerRequest;
use App\Http\Resources\Admin\AdminCustomerResource;
use App\Models\Customer;
use App\Models\User;
use App\Services\Admin\AdminCustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminCustomerController extends Controller
{
    public function __construct(public AdminCustomerService $customerService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['search', 'region_id', 'balance_status', 'is_active']);
        $customers = $this->customerService->listCustomers($filters);
        $summary = $this->customerService->summarizeCustomers($customers);

        return ApiResponseClass::sendResponse(
            [
                'items' => AdminCustomerResource::collection($customers)->resolve(),
                'summary' => $summary,
            ],
            'تم جلب قائمة البقالات بنجاح.',
            200
        );
    }

    public function store(StoreAdminCustomerRequest $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $result = $this->customerService->create($admin, $request->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        $status = $result['created'] ? 201 : 200;
        $message = $result['created']
            ? 'تمت إضافة البقالة بنجاح.'
            : 'البقالة مسجلة مسبقاً.';

        return ApiResponseClass::sendResponse(
            (new AdminCustomerResource($result['customer']))->resolve(),
            $message,
            $status
        );
    }

    public function update(UpdateAdminCustomerRequest $request, Customer $customer): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $updated = $this->customerService->update($admin, $customer, $request->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        return ApiResponseClass::sendResponse(
            (new AdminCustomerResource($updated))->resolve(),
            'تم تحديث بيانات البقالة بنجاح.',
            200
        );
    }

    public function toggle(Request $request, Customer $customer): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $updated = $this->customerService->toggle(
            $admin,
            $customer,
            $request->input('device_created_at')
        );

        return ApiResponseClass::sendResponse(
            (new AdminCustomerResource($updated))->resolve(),
            $updated->is_active ? 'تم تفعيل البقالة بنجاح.' : 'تم تعطيل البقالة بنجاح.',
            200
        );
    }

    public function statement(Request $request, Customer $customer): JsonResponse
    {
        $validator = Validator::make(
            $request->only(['from_date', 'to_date', 'type', 'per_page', 'page', 'customer_account_id', 'currency_code']),
            [
                'from_date' => ['nullable', 'date'],
                'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
                'type' => ['nullable', 'string', 'in:invoice,payment,return,adjustment,opening_balance,debit,credit'],
                'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
                'page' => ['nullable', 'integer', 'min:1'],
                'customer_account_id' => ['nullable', 'integer', 'exists:customer_accounts,id'],
                'currency_code' => ['nullable', 'string', 'size:3', 'exists:currencies,code'],
            ],
            [
                'from_date.date' => 'تاريخ البداية غير صالح.',
                'to_date.date' => 'تاريخ النهاية غير صالح.',
                'to_date.after_or_equal' => 'تاريخ النهاية يجب أن يكون مساوياً أو لاحقاً لتاريخ البداية.',
                'type.in' => 'نوع الحركة المحدد غير صالح.',
                'per_page.integer' => 'عدد السجلات لكل صفحة يجب أن يكون رقماً صحيحاً.',
                'customer_account_id.exists' => 'حساب البقالة المحدد غير موجود.',
                'currency_code.size' => 'رمز العملة يجب أن يتكون من 3 أحرف.',
                'currency_code.exists' => 'العملة المختارة غير صالحة.',
            ]
        );

        if ($validator->fails()) {
            return ApiResponseClass::sendValidationError(
                'بيانات التصفية غير صالحة.',
                $validator->errors()->toArray(),
                422
            );
        }

        try {
            $statement = $this->customerService->getStatement($customer, $validator->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        return ApiResponseClass::sendResponse(
            $statement,
            'تم جلب كشف حساب البقالة بنجاح.',
            200
        );
    }

    public function openAccount(OpenCustomerAccountRequest $request, Customer $customer): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $result = $this->customerService->openAccount($admin, $customer, $request->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        return ApiResponseClass::sendResponse(
            $result,
            'تم فتح حساب العملة للبقالة بنجاح.',
            201
        );
    }

    public function officePayment(StoreOfficePaymentRequest $request, Customer $customer): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $result = $this->customerService->recordOfficePayment($admin, $customer, $request->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        return ApiResponseClass::sendResponse(
            $result,
            'تم تسجيل سند التسديد المباشر في الإدارة بنجاح.',
            201
        );
    }
}
