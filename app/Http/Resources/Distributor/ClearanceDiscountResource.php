<?php

namespace App\Http\Resources\Distributor;

use App\Models\ClearanceDiscount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ClearanceDiscount
 */
class ClearanceDiscountResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'distributor_id' => $this->distributor_id,
            'clearance_carton_price' => $this->clearance_carton_price,
            'max_base_units' => (int) $this->max_base_units,
            'used_base_units' => (int) $this->used_base_units,
            'remaining_base_units' => $this->remainingBaseUnits(),
            'starts_at' => $this->starts_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'ends_at' => $this->ends_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
        ];
    }
}
