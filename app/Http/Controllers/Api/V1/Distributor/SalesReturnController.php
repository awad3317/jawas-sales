<?php

namespace App\Http\Controllers\Api\V1\Distributor;

use App\Classes\ApiResponseClass;
use App\Exceptions\DomainValidationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Distributor\StoreSalesReturnRequest;
use App\Http\Resources\Distributor\SalesReturnResource;
use App\Models\Customer;
use App\Models\SalesReturn;
use App\Models\User;
use App\Services\SalesReturnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class SalesReturnController extends Controller
{
    public function __construct(public SalesReturnService $salesReturnService) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        $returns = $this->salesReturnService->listDistributorReturns(
            $distributor,
            $request->only(['customer_id', 'invoice_id', 'cycle_id', 'settlement_cycle_id', 'settlement_type', 'current_cycle_only'])
        );

        return ApiResponseClass::sendResponse(
            SalesReturnResource::collection($returns),
            'تم جلب سجل مرتجعات المبيعات بنجاح.',
            200
        );
    }

    public function store(StoreSalesReturnRequest $request): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        try {
            $result = $this->salesReturnService->createOrGet($distributor, $request->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        } catch (ValidationException|HttpExceptionInterface $e) {
            throw $e;
        } catch (Throwable $e) {
            ApiResponseClass::throw($e, 'حدث خطأ أثناء تسجيل مرتجع المبيعات.');
        }

        $statusCode = $result['created'] ? 201 : 200;
        $message = $result['created']
            ? 'تم تسجيل مرتجع المبيعات بنجاح.'
            : 'مرتجع المبيعات مسجل مسبقاً.';

        return ApiResponseClass::sendResponse(
            new SalesReturnResource($result['return']),
            $message,
            $statusCode
        );
    }

    public function show(Request $request, SalesReturn $salesReturn): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        $loaded = $this->salesReturnService->getDistributorReturn($distributor, $salesReturn);

        return ApiResponseClass::sendResponse(
            new SalesReturnResource($loaded),
            'تم جلب تفاصيل مرتجع المبيعات بنجاح.',
            200
        );
    }

    public function returnableInvoices(Request $request, Customer $customer): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        $result = $this->salesReturnService->paginateReturnableInvoicesForCustomer(
            $distributor,
            $customer,
            $request->only(['q', 'only_returnable', 'currency', 'days', 'page', 'per_page', 'limit'])
        );

        return ApiResponseClass::sendResponse(
            $result['items'],
            'تم جلب الفواتير القابلة للإرجاع بنجاح.',
            200,
            $result['meta']
        );
    }
}
