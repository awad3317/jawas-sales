<?php

namespace App\Http\Controllers\Api\V1\Distributor;

use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use App\Http\Requests\Distributor\LoginRequest;
use App\Models\User;
use App\Services\Distributor\DistributorAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(public DistributorAuthService $authService) {}

    /**
     * Authenticate a distributor and issue a stateless Sanctum Bearer token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->authService->login(
            $validated['phone'],
            $validated['password'],
            $validated['device_id'] ?? null
        );

        if (! $result['success']) {
            return ApiResponseClass::sendError($result['message'], [], $result['status']);
        }

        return ApiResponseClass::sendResponse($result['data'], $result['message'], 200);
    }

    /**
     * Revoke the authenticated distributor's current Sanctum token.
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        $this->authService->logout($distributor);

        return ApiResponseClass::sendResponse(null, 'تم تسجيل الخروج بنجاح.', 200);
    }

    /**
     * Return the authenticated distributor's profile and active settlement cycle.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        return ApiResponseClass::sendResponse(
            $this->authService->me($distributor),
            'تم جلب بيانات الموزع بنجاح.',
            200
        );
    }
}
