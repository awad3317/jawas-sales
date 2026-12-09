<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\Admin\AdminTransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminTransactionController extends Controller
{
    public function __construct(public AdminTransactionService $transactionService) {}

    public function invoices(Request $request): JsonResponse
    {
        $filters = $request->only([
            'distributor_id',
            'region_id',
            'payment_type',
            'currency_code',
            'reprinted_only',
            'date_from',
            'date_to',
            'search',
            'per_page',
            'page',
        ]);

        return ApiResponseClass::sendResponse(
            $this->transactionService->listInvoices($filters),
            'تم جلب أرشيف الفواتير بنجاح.',
            200
        );
    }

    public function showInvoice(Invoice $invoice): JsonResponse
    {
        return ApiResponseClass::sendResponse(
            $this->transactionService->getInvoiceDetail($invoice),
            'تم جلب تفاصيل الفاتورة بنجاح.',
            200
        );
    }

    public function payments(Request $request): JsonResponse
    {
        $filters = $request->only([
            'distributor_id',
            'region_id',
            'currency_code',
            'reprinted_only',
            'date_from',
            'date_to',
            'search',
            'per_page',
            'page',
        ]);

        return ApiResponseClass::sendResponse(
            $this->transactionService->listPayments($filters),
            'تم جلب أرشيف سندات القبض بنجاح.',
            200
        );
    }

    public function showPayment(Payment $payment): JsonResponse
    {
        return ApiResponseClass::sendResponse(
            $this->transactionService->getPaymentDetail($payment),
            'تم جلب تفاصيل سند القبض بنجاح.',
            200
        );
    }
}
