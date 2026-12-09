<?php

namespace App\Services\Admin;

use App\Exceptions\DomainValidationException;
use App\Models\AdminSyncLog;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminDistributorService
{
    /**
     * List all field distributors with assigned routes, open cycle summary, and route store counts (zero N+1).
     *
     * @return Collection<int, User>
     */
    public function listDistributors(): Collection
    {
        $distributors = User::query()
            ->where('role', 'distributor')
            ->with([
                'assignedRegions:id,name,is_active',
                'settlementCycles' => fn ($query) => $query
                    ->select(['id', 'distributor_id', 'status', 'opened_at', 'expected_cash'])
                    ->where('status', 'open')
                    ->latest('opened_at'),
            ])
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return $this->hydrateCustomerCounts($distributors);
    }

    /**
     * Idempotently create a field distributor account and sync its distributor_region routes.
     *
     * @param  array{
     *     client_uuid?: ?string,
     *     name: string,
     *     phone: string,
     *     password: string,
     *     email?: ?string,
     *     is_active?: bool,
     *     region_ids?: list<int|string>,
     *     device_created_at?: ?string
     * }  $data
     * @return array{distributor: User, created: bool}
     */
    public function create(User $admin, array $data): array
    {
        $clientUuid = isset($data['client_uuid']) && trim((string) $data['client_uuid']) !== ''
            ? strtolower(trim((string) $data['client_uuid']))
            : null;

        return DB::transaction(function () use ($admin, $data, $clientUuid): array {
            if ($clientUuid !== null) {
                $existingLog = AdminSyncLog::query()
                    ->where('client_uuid', $clientUuid)
                    ->lockForUpdate()
                    ->first();

                if ($existingLog !== null && $existingLog->entity_id !== null) {
                    $existingUser = User::query()
                        ->where('role', 'distributor')
                        ->find($existingLog->entity_id);

                    if ($existingUser !== null) {
                        return [
                            'distributor' => $this->loadDistributorRelations($existingUser),
                            'created' => false,
                        ];
                    }
                }
            }

            $normalizedPhone = Customer::normalizeYemeniPhone((string) $data['phone']);
            if ($normalizedPhone === null || preg_match('/^967\d{9}$/', $normalizedPhone) !== 1) {
                throw DomainValidationException::withMessage('phone', 'رقم الهاتف يجب أن يتكون من 9 أرقام صحيحة.');
            }

            if (User::query()->where('phone', $normalizedPhone)->exists()) {
                throw DomainValidationException::withMessage('phone', 'رقم الهاتف مسجل مسبقاً لمستخدم آخر.');
            }

            $cleanEmail = isset($data['email']) && trim((string) $data['email']) !== ''
                ? strtolower(trim((string) $data['email']))
                : null;

            if ($cleanEmail !== null && User::query()->whereRaw('LOWER(email) = ?', [$cleanEmail])->exists()) {
                throw DomainValidationException::withMessage('email', 'البريد الإلكتروني مسجل مسبقاً.');
            }

            $regionIds = $this->validateAndNormalizeRegionIds($data['region_ids'] ?? []);
            $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;
            $now = now('Asia/Aden');
            $deviceCreatedAt = $this->parseTimestamp($data['device_created_at'] ?? null);

            $distributor = User::query()->create([
                'name' => trim((string) $data['name']),
                'phone' => $normalizedPhone,
                'email' => $cleanEmail,
                'password' => Hash::make((string) $data['password']),
                'role' => 'distributor',
                'region_id' => $regionIds[0] ?? null,
                'is_active' => $isActive,
            ]);

            if ($regionIds !== []) {
                $distributor->assignedRegions()->sync($regionIds);
            }

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'distributor_created',
                'entity_type' => 'User',
                'entity_id' => $distributor->id,
                'old_values' => null,
                'new_values' => [
                    'name' => $distributor->name,
                    'phone' => $distributor->phone,
                    'region_ids' => $regionIds,
                    'is_active' => (bool) $distributor->is_active,
                    'summary' => "إضافة موزع جديد: {$distributor->name}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $deviceCreatedAt,
                'created_at' => $now,
            ]);

            if ($clientUuid !== null) {
                AdminSyncLog::query()->create([
                    'client_uuid' => $clientUuid,
                    'admin_id' => $admin->id,
                    'action_type' => 'distributor.create',
                    'entity_id' => $distributor->id,
                    'result_payload' => ['distributor_id' => $distributor->id, 'phone' => $distributor->phone],
                    'device_created_at' => $deviceCreatedAt,
                ]);
            }

            return [
                'distributor' => $this->loadDistributorRelations($distributor),
                'created' => true,
            ];
        });
    }

    /**
     * Update distributor profile, optional password, status, and assigned route regions.
     *
     * @param  array{
     *     name: string,
     *     phone: string,
     *     password?: ?string,
     *     email?: ?string,
     *     is_active?: bool,
     *     region_ids?: list<int|string>,
     *     device_created_at?: ?string
     * }  $data
     */
    public function update(User $admin, User $distributor, array $data): User
    {
        $this->ensureTargetIsDistributor($distributor);

        return DB::transaction(function () use ($admin, $distributor, $data): User {
            /** @var User $locked */
            $locked = User::query()
                ->whereKey($distributor->id)
                ->with('assignedRegions:id,name')
                ->lockForUpdate()
                ->firstOrFail();

            $normalizedPhone = Customer::normalizeYemeniPhone((string) $data['phone']);
            if ($normalizedPhone === null || preg_match('/^967\d{9}$/', $normalizedPhone) !== 1) {
                throw DomainValidationException::withMessage('phone', 'رقم الهاتف يجب أن يتكون من 9 أرقام صحيحة.');
            }

            if (User::query()->where('phone', $normalizedPhone)->whereKeyNot($locked->id)->exists()) {
                throw DomainValidationException::withMessage('phone', 'رقم الهاتف مسجل مسبقاً لمستخدم آخر.');
            }

            $cleanEmail = array_key_exists('email', $data)
                ? ($data['email'] !== null && trim((string) $data['email']) !== ''
                    ? strtolower(trim((string) $data['email']))
                    : null)
                : $locked->email;

            if (
                $cleanEmail !== null
                && User::query()->whereRaw('LOWER(email) = ?', [$cleanEmail])->whereKeyNot($locked->id)->exists()
            ) {
                throw DomainValidationException::withMessage('email', 'البريد الإلكتروني مسجل مسبقاً.');
            }

            $oldValues = [
                'name' => $locked->name,
                'phone' => $locked->phone,
                'email' => $locked->email,
                'is_active' => (bool) $locked->is_active,
                'region_ids' => $locked->assignedRegions->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(),
            ];

            $newActive = array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : (bool) $locked->is_active;

            $updatePayload = [
                'name' => trim((string) $data['name']),
                'phone' => $normalizedPhone,
                'email' => $cleanEmail,
                'is_active' => $newActive,
            ];

            if (isset($data['password']) && is_string($data['password']) && trim($data['password']) !== '') {
                $updatePayload['password'] = Hash::make($data['password']);
            }

            $newRegionIds = $oldValues['region_ids'];
            if (array_key_exists('region_ids', $data)) {
                $newRegionIds = $this->validateAndNormalizeRegionIds($data['region_ids'] ?? []);
                $updatePayload['region_id'] = $newRegionIds[0] ?? null;
                $locked->assignedRegions()->sync($newRegionIds);
            }

            $locked->update($updatePayload);

            if (! $newActive) {
                $locked->tokens()->delete();
            }

            $now = now('Asia/Aden');
            $deviceCreatedAt = $this->parseTimestamp($data['device_created_at'] ?? null);

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'distributor_updated',
                'entity_type' => 'User',
                'entity_id' => $locked->id,
                'old_values' => $oldValues,
                'new_values' => [
                    'name' => $locked->name,
                    'phone' => $locked->phone,
                    'is_active' => (bool) $locked->is_active,
                    'region_ids' => $newRegionIds,
                    'summary' => "تعديل بيانات الموزع: {$locked->name}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $deviceCreatedAt,
                'created_at' => $now,
            ]);

            return $this->loadDistributorRelations($locked->fresh() ?? $locked);
        });
    }

    /**
     * Toggle a distributor's active status, revoking all Sanctum tokens immediately on deactivation.
     */
    public function toggle(User $admin, User $distributor, ?string $deviceCreatedAt = null): User
    {
        $this->ensureTargetIsDistributor($distributor);

        return DB::transaction(function () use ($admin, $distributor, $deviceCreatedAt): User {
            /** @var User $locked */
            $locked = User::query()->whereKey($distributor->id)->lockForUpdate()->firstOrFail();

            $oldActive = (bool) $locked->is_active;
            $locked->update(['is_active' => ! $oldActive]);

            if (! $locked->is_active) {
                $locked->tokens()->delete();
            }

            $now = now('Asia/Aden');
            $actionText = $locked->is_active ? 'تفعيل حساب' : 'تعطيل وسحب جلسات';

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'distributor_toggled',
                'entity_type' => 'User',
                'entity_id' => $locked->id,
                'old_values' => ['is_active' => $oldActive],
                'new_values' => [
                    'is_active' => (bool) $locked->is_active,
                    'summary' => "{$actionText} الموزع: {$locked->name}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $this->parseTimestamp($deviceCreatedAt),
                'created_at' => $now,
            ]);

            return $this->loadDistributorRelations($locked->fresh() ?? $locked);
        });
    }

    /**
     * Sync distributor_region pivot table for a distributor's assigned routes.
     *
     * @param  list<int|string>  $regionIds
     */
    public function assignRegions(User $admin, User $distributor, array $regionIds, ?string $deviceCreatedAt = null): User
    {
        $this->ensureTargetIsDistributor($distributor);

        return DB::transaction(function () use ($admin, $distributor, $regionIds, $deviceCreatedAt): User {
            /** @var User $locked */
            $locked = User::query()
                ->whereKey($distributor->id)
                ->with('assignedRegions:id,name')
                ->lockForUpdate()
                ->firstOrFail();

            $oldIds = $locked->assignedRegions->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
            $normalizedIds = $this->validateAndNormalizeRegionIds($regionIds);

            $locked->assignedRegions()->sync($normalizedIds);
            $locked->update(['region_id' => $normalizedIds[0] ?? null]);

            $now = now('Asia/Aden');

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'distributor_regions_updated',
                'entity_type' => 'User',
                'entity_id' => $locked->id,
                'old_values' => ['region_ids' => $oldIds],
                'new_values' => [
                    'region_ids' => $normalizedIds,
                    'summary' => "تحديث مناطق خط سير الموزع: {$locked->name}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $this->parseTimestamp($deviceCreatedAt),
                'created_at' => $now,
            ]);

            return $this->loadDistributorRelations($locked->fresh() ?? $locked);
        });
    }

    /**
     * Clear the distributor's device lock (device_id = null), revoke active Sanctum tokens, and record audit log.
     */
    public function resetDevice(User $admin, User $distributor, ?string $deviceCreatedAt = null): User
    {
        $this->ensureTargetIsDistributor($distributor);

        return DB::transaction(function () use ($admin, $distributor, $deviceCreatedAt): User {
            /** @var User $locked */
            $locked = User::query()->whereKey($distributor->id)->lockForUpdate()->firstOrFail();

            $oldDeviceId = $locked->device_id;
            $locked->update(['device_id' => null]);
            $revokedTokens = $locked->tokens()->delete();

            $now = now('Asia/Aden');

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'distributor_device_reset',
                'entity_type' => 'User',
                'entity_id' => $locked->id,
                'old_values' => ['device_id' => $oldDeviceId],
                'new_values' => [
                    'device_id' => null,
                    'revoked_tokens' => $revokedTokens,
                    'summary' => "تصفير قفل الجهاز للموزع: {$locked->name}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $this->parseTimestamp($deviceCreatedAt),
                'created_at' => $now,
            ]);

            return $this->loadDistributorRelations($locked->fresh() ?? $locked);
        });
    }

    public function loadDistributorRelations(User $distributor): User
    {
        $distributor->load([
            'assignedRegions:id,name,is_active',
            'settlementCycles' => fn ($query) => $query
                ->select(['id', 'distributor_id', 'status', 'opened_at', 'expected_cash'])
                ->where('status', 'open')
                ->latest('opened_at'),
        ]);

        return $this->hydrateCustomerCounts(new Collection([$distributor]))->firstOrFail();
    }

    /**
     * @param  Collection<int, User>  $distributors
     * @return Collection<int, User>
     */
    private function hydrateCustomerCounts(Collection $distributors): Collection
    {
        if ($distributors->isEmpty()) {
            return $distributors;
        }

        $countsByRegion = Customer::query()
            ->where('is_active', true)
            ->selectRaw('region_id, COUNT(*) as cnt')
            ->groupBy('region_id')
            ->pluck('cnt', 'region_id');

        foreach ($distributors as $dist) {
            $total = 0;
            foreach ($dist->assignedRegions as $region) {
                $total += (int) ($countsByRegion[$region->id] ?? 0);
            }
            $dist->setAttribute('route_customers_count', $total);
        }

        return $distributors;
    }

    private function ensureTargetIsDistributor(User $user): void
    {
        if ($user->role !== 'distributor') {
            throw DomainValidationException::withMessage('distributor', 'الحساب المحدد ليس حساب موزع.');
        }
    }

    /**
     * @param  array<int, mixed>  $rawRegionIds
     * @return list<int>
     */
    private function validateAndNormalizeRegionIds(array $rawRegionIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $rawRegionIds),
            fn (int $id): bool => $id > 0
        )));

        if ($cleanIds === []) {
            return [];
        }

        $existingCount = Region::query()->whereIn('id', $cleanIds)->count();
        if ($existingCount !== count($cleanIds)) {
            throw DomainValidationException::withMessage('region_ids', 'إحدى المناطق المختارة غير موجودة في النظام.');
        }

        return $cleanIds;
    }

    private function parseTimestamp(mixed $value): Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return now('Asia/Aden');
        }

        $trimmed = trim($value);
        $hasTz = (bool) preg_match('/(Z|[+-]\d{2}:?\d{2})$/i', $trimmed);

        return $hasTz
            ? Carbon::parse($trimmed)->setTimezone('Asia/Aden')
            : Carbon::parse($trimmed, 'Asia/Aden');
    }
}
