<?php

namespace App\Http\Controllers\Api\V1\Distributor;

use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use App\Http\Requests\Distributor\StoreCustomerRequest;
use App\Http\Requests\Distributor\UpdateCustomerRequest;
use App\Http\Resources\Distributor\CustomerResource;
use App\Models\Customer;
use App\Models\User;
use App\Services\Distributor\CustomerService;
use App\Services\StatementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CustomerController extends Controller
{
    public function __construct(
        public CustomerService $customerService,
        public StatementService $statementService,
    ) {}

    /**
     * Return active customers ordered by name with optional filters.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        $customers = $this->customerService->listActiveCustomers(
            $distributor,
            $request->only(['region_id', 'search', 'has_debt'])
        );

        return ApiResponseClass::sendResponse(
            CustomerResource::collection($customers),
            'تم جلب قائمة العملاء بنجاح.',
            200
        );
    }

    /**
     * Create a new customer or return existing customer idempotently by client_uuid.
     */
    public function store(StoreCustomerRequest $request): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        $result = $this->customerService->createOrGet($distributor, $request->validated());

        $statusCode = $result['created'] ? 201 : 200;
        $message = $result['created']
            ? 'تمت إضافة البقالة بنجاح.'
            : 'البقالة مسجلة مسبقاً.';

        return ApiResponseClass::sendResponse(
            new CustomerResource($result['customer']),
            $message,
            $statusCode
        );
    }

    /**
     * Update a customer's editable profile fields and record a before/after audit log.
     */
    public function update(UpdateCustomerRequest $request, Customer $customer): JsonResponse
    {
        if (! $customer->is_active) {
            return ApiResponseClass::sendError('العميل المطلوب غير موجود أو غير نشط.', [], 404);
        }

        /** @var User $distributor */
        $distributor = $request->user();

        $updated = $this->customerService->update($distributor, $customer, $request->validated());

        return ApiResponseClass::sendResponse(
            new CustomerResource($updated),
            'تم تحديث بيانات البقالة بنجاح.',
            200
        );
    }

    /**
     * Return the immutable ledger account statement ("له / عليه") for a customer.
     */
    public function statement(Request $request, Customer $customer): JsonResponse
    {
        if (! $customer->is_active) {
            return ApiResponseClass::sendError('العميل المطلوب غير موجود أو غير نشط.', [], 404);
        }

        $validator = Validator::make(
            $request->only(['from_date', 'to_date', 'type', 'per_page', 'page', 'customer_account_id', 'currency_code']),
            [
                'from_date' => ['nullable', 'date'],
                'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
                'type' => ['nullable', 'string', 'in:invoice,payment,return,adjustment,debit,credit'],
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

        /** @var User $distributor */
        $distributor = $request->user();

        $statement = $this->statementService->getCustomerStatement($customer, $validator->validated(), $distributor);

        return ApiResponseClass::sendResponse(
            $statement,
            'تم جلب كشف حساب العميل بنجاح.',
            200
        );
    }
}
