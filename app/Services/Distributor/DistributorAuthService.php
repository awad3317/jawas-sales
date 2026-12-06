<?php

namespace App\Services\Distributor;

use App\Http\Resources\Distributor\DistributorProfileResource;
use App\Http\Resources\Distributor\SettlementCycleResource;
use App\Models\SettlementCycle;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class DistributorAuthService
{
    /**
     * Authenticate a distributor by phone and password and issue a Sanctum token.
     *
     * @return array{success: bool, status: int, message: string, data?: array<string, mixed>}
     */
    public function login(string $phone, string $password, ?string $deviceId = null): array
    {
        $user = User::query()
            ->select([
                'id',
                'name',
                'phone',
                'email',
                'password',
                'role',
                'region_id',
                'device_id',
                'last_synced_at',
                'is_active',
            ])
            ->with(['region:id,name'])
            ->where('phone', $phone)
            ->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            return [
                'success' => false,
                'status' => 401,
                'message' => 'بيانات الدخول غير صحيحة.',
            ];
        }

        if (! $user->is_active) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'هذا الحساب موقوف حالياً. يرجى مراجعة الإدارة.',
            ];
        }

        if ($user->role !== 'distributor') {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'غير مصرح لهذا الحساب باستخدام تطبيق الموزعين.',
            ];
        }

        $cleanDeviceId = $deviceId !== null ? trim($deviceId) : '';
        if ($cleanDeviceId !== '' && $user->device_id !== $cleanDeviceId) {
            $user->update(['device_id' => $cleanDeviceId]);
        }

        $tokenName = $cleanDeviceId !== '' ? $cleanDeviceId : 'distributor-pwa';
        $plainTextToken = $user->createToken($tokenName, ['distributor'])->plainTextToken;

        $openCycle = $this->findOpenSettlementCycle($user->id);

        return [
            'success' => true,
            'status' => 200,
            'message' => 'تم تسجيل الدخول بنجاح.',
            'data' => [
                'token' => $plainTextToken,
                'token_type' => 'Bearer',
                'distributor' => new DistributorProfileResource($user),
                'settlement_cycle' => $openCycle !== null ? new SettlementCycleResource($openCycle) : null,
            ],
        ];
    }

    /**
     * Revoke the distributor's current Sanctum personal access token.
     */
    public function logout(User $distributor): void
    {
        $token = $distributor->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }

    /**
     * Return authenticated distributor profile and active settlement cycle status.
     *
     * @return array<string, mixed>
     */
    public function me(User $distributor): array
    {
        $distributor->loadMissing(['region:id,name']);
        $openCycle = $this->findOpenSettlementCycle($distributor->id);

        return [
            'distributor' => new DistributorProfileResource($distributor),
            'settlement_cycle' => $openCycle !== null ? new SettlementCycleResource($openCycle) : null,
        ];
    }

    private function findOpenSettlementCycle(int $distributorId): ?SettlementCycle
    {
        return SettlementCycle::query()
            ->select([
                'id',
                'distributor_id',
                'status',
                'opened_at',
                'closed_at',
                'expected_cash',
                'received_cash',
                'cash_variance',
                'notes',
            ])
            ->where('distributor_id', $distributorId)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();
    }
}
