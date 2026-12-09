<?php

namespace App\Http\Resources\Admin;

use App\Models\Customer;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin User
 */
class AdminDistributorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $assignedRegions = $this->relationLoaded('assignedRegions')
            ? $this->assignedRegions->sortBy('name')->values()
            : collect();

        $assignedRegionIds = $assignedRegions
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();

        $activeCycle = null;
        if ($this->relationLoaded('settlementCycles')) {
            /** @var SettlementCycle|null $cycle */
            $cycle = $this->settlementCycles->firstWhere('status', 'open');
            if ($cycle !== null) {
                $activeCycle = [
                    'id' => $cycle->id,
                    'status' => $cycle->status,
                    'opened_at' => $cycle->opened_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
                    'expected_cash' => $cycle->expected_cash,
                ];
            }
        }

        $rawDeviceId = trim((string) ($this->device_id ?? ''));
        $hasDeviceLock = $rawDeviceId !== '';

        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'phone_local' => Customer::formatLocalPhone($this->phone),
            'email' => $this->email,
            'role' => $this->role,
            'region_id' => $this->region_id !== null ? (int) $this->region_id : null,
            'is_active' => (bool) $this->is_active,
            'has_device_lock' => $hasDeviceLock,
            'device_id_preview' => $hasDeviceLock ? Str::limit($rawDeviceId, 18) : null,
            'assigned_region_ids' => $assignedRegionIds,
            'assigned_regions' => $assignedRegions->map(fn (Region $region): array => [
                'id' => $region->id,
                'name' => $region->name,
                'is_active' => (bool) $region->is_active,
            ])->all(),
            'customers_count' => (int) ($this->getAttribute('route_customers_count') ?? 0),
            'active_cycle' => $activeCycle,
            'last_synced_at' => $this->last_synced_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
        ];
    }
}
