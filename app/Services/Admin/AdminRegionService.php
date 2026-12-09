<?php

namespace App\Services\Admin;

use App\Exceptions\DomainValidationException;
use App\Models\AdminSyncLog;
use App\Models\AuditLog;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdminRegionService
{
    /**
     * List all regions with customer and distributor counts, ordered alphabetically.
     *
     * @return Collection<int, Region>
     */
    public function listRegions(): Collection
    {
        return Region::query()
            ->withCount([
                'customers' => fn ($query) => $query->where('is_active', true),
                'distributors',
            ])
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }

    /**
     * Idempotently create a new region and write audit + sync logs.
     *
     * @param  array{client_uuid?: ?string, name: string, is_active?: bool, device_created_at?: ?string}  $data
     * @return array{region: Region, created: bool}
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
                    $existingRegion = Region::query()
                        ->withCount([
                            'customers' => fn ($query) => $query->where('is_active', true),
                            'distributors',
                        ])
                        ->find($existingLog->entity_id);

                    if ($existingRegion !== null) {
                        return [
                            'region' => $existingRegion,
                            'created' => false,
                        ];
                    }
                }
            }

            $cleanName = trim((string) $data['name']);
            $duplicateName = Region::query()->where('name', $cleanName)->exists();
            if ($duplicateName) {
                throw DomainValidationException::withMessage('name', 'اسم المنطقة مسجل مسبقاً.');
            }

            $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;
            $now = now('Asia/Aden');
            $deviceCreatedAt = $this->parseTimestamp($data['device_created_at'] ?? null);

            $region = Region::query()->create([
                'name' => $cleanName,
                'is_active' => $isActive,
            ]);

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'region_created',
                'entity_type' => 'Region',
                'entity_id' => $region->id,
                'old_values' => null,
                'new_values' => [
                    'name' => $region->name,
                    'is_active' => (bool) $region->is_active,
                    'summary' => "إضافة منطقة جديدة: {$region->name}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $deviceCreatedAt,
                'created_at' => $now,
            ]);

            if ($clientUuid !== null) {
                AdminSyncLog::query()->create([
                    'client_uuid' => $clientUuid,
                    'admin_id' => $admin->id,
                    'action_type' => 'region.create',
                    'entity_id' => $region->id,
                    'result_payload' => ['region_id' => $region->id, 'name' => $region->name],
                    'device_created_at' => $deviceCreatedAt,
                ]);
            }

            return [
                'region' => $this->loadCounts($region),
                'created' => true,
            ];
        });
    }

    /**
     * Update a region's name and optional active status.
     *
     * @param  array{name: string, is_active?: bool, device_created_at?: ?string}  $data
     */
    public function update(User $admin, Region $region, array $data): Region
    {
        return DB::transaction(function () use ($admin, $region, $data): Region {
            /** @var Region $locked */
            $locked = Region::query()->whereKey($region->id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'name' => $locked->name,
                'is_active' => (bool) $locked->is_active,
            ];

            $newName = trim((string) $data['name']);
            if ($newName !== $locked->name) {
                $duplicate = Region::query()
                    ->where('name', $newName)
                    ->whereKeyNot($locked->id)
                    ->exists();
                if ($duplicate) {
                    throw DomainValidationException::withMessage('name', 'اسم المنطقة مسجل مسبقاً.');
                }
            }

            $newActive = array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : (bool) $locked->is_active;

            $locked->update([
                'name' => $newName,
                'is_active' => $newActive,
            ]);

            $now = now('Asia/Aden');
            $deviceCreatedAt = $this->parseTimestamp($data['device_created_at'] ?? null);

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'region_updated',
                'entity_type' => 'Region',
                'entity_id' => $locked->id,
                'old_values' => $oldValues,
                'new_values' => [
                    'name' => $locked->name,
                    'is_active' => (bool) $locked->is_active,
                    'summary' => "تعديل منطقة: {$locked->name}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $deviceCreatedAt,
                'created_at' => $now,
            ]);

            return $this->loadCounts($locked->fresh() ?? $locked);
        });
    }

    /**
     * Toggle a region's active status with optional offline idempotency support.
     */
    public function toggle(User $admin, Region $region, ?string $deviceCreatedAt = null): Region
    {
        return DB::transaction(function () use ($admin, $region, $deviceCreatedAt): Region {
            /** @var Region $locked */
            $locked = Region::query()->whereKey($region->id)->lockForUpdate()->firstOrFail();

            $oldActive = (bool) $locked->is_active;
            $locked->update(['is_active' => ! $oldActive]);

            $now = now('Asia/Aden');
            $statusLabel = $locked->is_active ? 'تفعيل' : 'تعطيل';

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'region_toggled',
                'entity_type' => 'Region',
                'entity_id' => $locked->id,
                'old_values' => ['is_active' => $oldActive],
                'new_values' => [
                    'is_active' => (bool) $locked->is_active,
                    'summary' => "{$statusLabel} منطقة: {$locked->name}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $this->parseTimestamp($deviceCreatedAt),
                'created_at' => $now,
            ]);

            return $this->loadCounts($locked->fresh() ?? $locked);
        });
    }

    public function loadCounts(Region $region): Region
    {
        return $region->loadCount([
            'customers' => fn ($query) => $query->where('is_active', true),
            'distributors',
        ]);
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
