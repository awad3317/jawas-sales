<?php

namespace App\Services\Admin;

use App\Http\Resources\Admin\AdminProfileResource;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AdminAuthService
{
    /**
     * Authenticate an active administrator using phone (normalized 9-digit/967) or email + password.
     * Supports multiple concurrent devices/sessions (no single device lock on admins).
     *
     * @return array{success: bool, status: int, message: string, data?: array<string, mixed>}
     */
    public function login(string $identifier, string $password, ?string $deviceName = null): array
    {
        $trimmed = trim($identifier);

        $query = User::query()->select([
            'id',
            'name',
            'phone',
            'email',
            'password',
            'role',
            'is_active',
        ]);

        if (str_contains($trimmed, '@')) {
            $query->whereRaw('LOWER(email) = ?', [strtolower($trimmed)]);
        } else {
            $normalizedPhone = Customer::normalizeYemeniPhone($trimmed) ?? $trimmed;
            $localPhone = Customer::formatLocalPhone($normalizedPhone);
            $query->where(function ($sub) use ($trimmed, $normalizedPhone, $localPhone): void {
                $sub->where('phone', $normalizedPhone)
                    ->orWhere('phone', $trimmed);
                if ($localPhone !== null && $localPhone !== '' && $localPhone !== $normalizedPhone) {
                    $sub->orWhere('phone', $localPhone);
                }
            });
        }

        $user = $query->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            return [
                'success' => false,
                'status' => 401,
                'message' => 'رقم الهاتف أو كلمة المرور غير صحيحة',
            ];
        }

        if (! $user->is_active) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'هذا الحساب موقوف حالياً. يرجى مراجعة الإدارة.',
            ];
        }

        if (! in_array($user->role, ['admin', 'super_admin'], true)) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'غير مصرح لهذا الحساب بالوصول إلى لوحة الإدارة.',
            ];
        }

        $tokenName = ($deviceName !== null && trim($deviceName) !== '')
            ? trim($deviceName)
            : 'admin-pwa';

        $plainTextToken = $user->createToken($tokenName, ['admin'])->plainTextToken;

        return [
            'success' => true,
            'status' => 200,
            'message' => 'تم تسجيل الدخول إلى لوحة الإدارة بنجاح.',
            'data' => [
                'token' => $plainTextToken,
                'token_type' => 'Bearer',
                'admin' => new AdminProfileResource($user),
            ],
        ];
    }

    /**
     * Revoke only the current Sanctum token used on this device.
     */
    public function logout(User $admin): void
    {
        $token = $admin->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }

    /**
     * Return the authenticated admin profile payload.
     *
     * @return array<string, mixed>
     */
    public function me(User $admin): array
    {
        return [
            'admin' => new AdminProfileResource($admin),
        ];
    }
}
