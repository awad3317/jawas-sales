<?php

namespace App\Http\Resources\Distributor;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class DistributorProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'role' => $this->role,
            'region_id' => $this->region_id,
            'region_name' => $this->whenLoaded('region', fn (): ?string => $this->region?->name),
            'device_id' => $this->device_id,
            'last_synced_at' => $this->last_synced_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'is_active' => (bool) $this->is_active,
        ];
    }
}
