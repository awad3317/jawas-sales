<?php

namespace App\Http\Controllers\Api\V1\Distributor;

use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use App\Http\Requests\Distributor\StoreCustomerRequest;
use App\Http\Resources\Distributor\CustomerResource;
use App\Models\User;
use App\Services\Distributor\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct(public CustomerService $customerService) {}

    /**
     * Return active customers ordered by name with optional filters.
     */
    public function index(Request $request): JsonResponse
    {
        $customers = $this->customerService->listActiveCustomers(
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
}
