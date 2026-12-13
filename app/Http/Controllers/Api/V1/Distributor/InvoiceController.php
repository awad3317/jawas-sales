<?php

namespace App\Http\Controllers\Api\V1\Distributor;

use App\Classes\ApiResponseClass;
use App\Exceptions\DomainValidationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Distributor\StoreInvoiceRequest;
use App\Http\Resources\Distributor\InvoiceResource;
use App\Models\Invoice;
use App\Models\User;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class InvoiceController extends Controller
{
    public function __construct(public InvoiceService $invoiceService) {}

    /**
     * List invoices created by the authenticated distributor, latest first.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        $invoices = $this->invoiceService->listDistributorInvoices(
            $distributor,
            $request->only(['customer_id', 'settlement_cycle_id', 'payment_type', 'current_cycle_only'])
        );

        return ApiResponseClass::sendResponse(
            InvoiceResource::collection($invoices),
            'تم جلب سجل الفواتير بنجاح.',
            200
        );
    }

    /**
     * Create a new mixed-unit invoice or return existing invoice idempotently by client_uuid.
     */
    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        try {
            $result = $this->invoiceService->createOrGet($distributor, $request->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        } catch (ValidationException|HttpExceptionInterface $e) {
            throw $e;
        } catch (Throwable $e) {
            ApiResponseClass::throw($e, 'حدث خطأ أثناء إصدار الفاتورة، يرجى المحاولة لاحقاً.');
        }

        $statusCode = $result['created'] ? 201 : 200;
        $isSplit = (bool) ($result['is_split'] ?? false);

        if ($isSplit) {
            $message = $result['created']
                ? 'تم تقسيم وإصدار الفواتير حسب عملة الأصناف بنجاح.'
                : 'الفواتير المقسّمة مسجلة مسبقاً.';

            return ApiResponseClass::sendResponse(
                [
                    'is_split' => true,
                    'checkout_group_uuid' => $result['checkout_group_uuid'],
                    'invoices_count' => count($result['invoices']),
                    'invoices' => InvoiceResource::collection($result['invoices'])->resolve(),
                ],
                $message,
                $statusCode
            );
        }

        $message = $result['created']
            ? 'تم إصدار الفاتورة بنجاح.'
            : 'الفاتورة مسجلة مسبقاً.';

        return ApiResponseClass::sendResponse(
            new InvoiceResource($result['invoice']),
            $message,
            $statusCode
        );
    }

    /**
     * Display a single invoice belonging to the authenticated distributor.
     */
    public function show(Request $request, Invoice $invoice): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        $loadedInvoice = $this->invoiceService->getDistributorInvoice($distributor, $invoice);

        return ApiResponseClass::sendResponse(
            new InvoiceResource($loadedInvoice),
            'تم جلب تفاصيل الفاتورة بنجاح.',
            200
        );
    }

    /**
     * Record a print event on an invoice and write a red-flag audit log on reprints (print_count > 1).
     */
    public function recordPrint(Request $request, Invoice $invoice): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        try {
            $updatedInvoice = $this->invoiceService->recordPrint($distributor, $invoice);
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (Throwable $e) {
            ApiResponseClass::throw($e, 'حدث خطأ أثناء تسجيل طباعة الفاتورة.');
        }

        $message = $updatedInvoice->print_count > 1
            ? 'تم تسجيل إعادة طباعة الفاتورة في سجل المراجعة.'
            : 'تم تسجيل الطباعة الأولى للفاتورة بنجاح.';

        return ApiResponseClass::sendResponse(
            new InvoiceResource($updatedInvoice),
            $message,
            200
        );
    }
}
