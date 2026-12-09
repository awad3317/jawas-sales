<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Classes\ApiResponseClass;
use App\Exceptions\DomainValidationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateCurrencyRequest;
use App\Http\Resources\Admin\AdminCurrencyResource;
use App\Models\Currency;
use App\Models\User;
use App\Services\Admin\AdminCurrencyService;
use Illuminate\Http\JsonResponse;

class AdminCurrencyController extends Controller
{
    public function __construct(public AdminCurrencyService $currencyService) {}

    public function index(): JsonResponse
    {
        $currencies = $this->currencyService->listCurrencies();

        return ApiResponseClass::sendResponse(
            AdminCurrencyResource::collection($currencies),
            'تم جلب قائمة العملات وأسعار الصرف بنجاح.',
            200
        );
    }

    public function update(UpdateCurrencyRequest $request, Currency $currency): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $updated = $this->currencyService->update($admin, $currency, $request->validated());
        } catch (DomainValidationException $e) {
            return ApiResponseClass::sendValidationError($e->domainMessage, $e->errors(), 422);
        }

        return ApiResponseClass::sendResponse(
            new AdminCurrencyResource($updated),
            'تم تحديث سعر الصرف بنجاح.',
            200
        );
    }
}
