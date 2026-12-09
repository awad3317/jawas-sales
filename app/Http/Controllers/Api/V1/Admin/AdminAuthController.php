<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminLoginRequest;
use App\Models\User;
use App\Services\Admin\AdminAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminAuthController extends Controller
{
    public function __construct(public AdminAuthService $authService) {}

    /**
     * Authenticate an active administrator and return a Sanctum Bearer token.
     */
    public function login(AdminLoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->authService->login(
            (string) $validated['identifier'],
            (string) $validated['password'],
            $validated['device_name'] ?? null
        );

        if (! $result['success']) {
            return ApiResponseClass::sendError($result['message'], [], $result['status']);
        }

        return ApiResponseClass::sendResponse($result['data'], $result['message'], $result['status']);
    }

    /**
     * Return the currently authenticated administrator's profile.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        return ApiResponseClass::sendResponse(
            $this->authService->me($admin),
            'تم جلب بيانات المشرف بنجاح.',
            200
        );
    }

    /**
     * Revoke the current administrator Sanctum token.
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $this->authService->logout($admin);

        return ApiResponseClass::sendResponse(null, 'تم تسجيل الخروج من لوحة الإدارة بنجاح.', 200);
    }
}
