<?php

namespace App\Http\Controllers\Api\V1\Distributor;

use App\Classes\ApiResponseClass;
use App\Exceptions\DomainValidationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Distributor\StorePaymentRequest;
use App\Http\Resources\Distributor\PaymentResource;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(public PaymentService $paymentService) {}

    /**
     * List payment receipts recorded by the authenticated distributor, latest first.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        $payments = $this->paymentService->listDistributorPayments(
            $distributor,
            $request->only(['customer_id', 'settlement_cycle_id', 'invoice_id', 'current_cycle_only'])
        );

        return ApiResponseClass::sendResponse(
            PaymentResource::collection($payments),
            'تم جلب سجل سندات القبض بنجاح.',
            200
        );
    }

    /**
     * Create a new payment receipt or return existing receipt idempotently by client_uuid.
     */
    public function store(StorePaymentRequest $request): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        try {
            $result = $this->paymentService->createOrGet($distributor, $request->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        } catch (ValidationException|HttpExceptionInterface $e) {
            throw $e;
        } catch (Throwable $e) {
            ApiResponseClass::throw($e, 'حدث خطأ أثناء حفظ سند القبض، يرجى المحاولة لاحقاً.');
        }

        $statusCode = $result['created'] ? 201 : 200;
        $message = $result['created']
            ? 'تم تسجيل سند القبض بنجاح.'
            : 'سند القبض مسجل مسبقاً.';

        return ApiResponseClass::sendResponse(
            new PaymentResource($result['payment']),
            $message,
            $statusCode
        );
    }

    /**
     * Record a print event on a payment receipt and write a red-flag audit log on reprints (print_count > 1).
     */
    public function recordPrint(Request $request, Payment $payment): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        try {
            $updatedPayment = $this->paymentService->recordPrint($distributor, $payment);
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (Throwable $e) {
            ApiResponseClass::throw($e, 'حدث خطأ أثناء تسجيل طباعة سند القبض.');
        }

        $message = $updatedPayment->print_count > 1
            ? 'تم تسجيل إعادة طباعة سند القبض في سجل المراجعة.'
            : 'تم تسجيل الطباعة الأولى لسند القبض بنجاح.';

        return ApiResponseClass::sendResponse(
            new PaymentResource($updatedPayment),
            $message,
            200
        );
    }
}
