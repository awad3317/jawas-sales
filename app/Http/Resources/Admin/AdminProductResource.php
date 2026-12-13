<?php

namespace App\Http\Resources\Admin;

use App\Models\ClearanceDiscount;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class AdminProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $unitsPerCarton = max(1, (int) $this->units_per_carton);
        $now = now('Asia/Aden');

        /** @var ClearanceDiscount|null $activeClearance */
        $activeClearance = null;
        if ($this->relationLoaded('clearanceDiscounts')) {
            $activeClearance = $this->clearanceDiscounts
                ->sortByDesc('id')
                ->first(function (ClearanceDiscount $discount) use ($now): bool {
                    if (! $discount->is_active || $discount->remainingBaseUnits() <= 0) {
                        return false;
                    }
                    if ($discount->ends_at !== null && $discount->ends_at->copy()->setTimezone('Asia/Aden')->lt($now)) {
                        return false;
                    }

                    return true;
                });
        }

        $hasClearance = $activeClearance !== null;
        $maxCartons = $hasClearance ? (int) ceil((int) $activeClearance->max_base_units / $unitsPerCarton) : null;
        $remainingCartons = $hasClearance ? intdiv($activeClearance->remainingBaseUnits(), $unitsPerCarton) : null;

        $hasLockedFlag = array_key_exists('units_per_carton_locked', $this->resource->getAttributes());
        $hasDistClearancesCount = array_key_exists('active_distributor_clearances_count', $this->resource->getAttributes());
        $majorUnitName = $this->resource->majorUnitName();

        return [
            'id' => (int) $this->id,
            'category_id' => (int) $this->category_id,
            'category_name' => $this->whenLoaded('category', fn (): ?string => $this->category?->name),
            'sku' => $this->sku,
            'name' => (string) $this->name,
            'major_unit_name' => $majorUnitName,
            'small_unit_name' => (string) ($this->small_unit_name ?: 'باكت'),
            'large_unit_name' => $majorUnitName,
            'units_per_carton' => $unitsPerCarton,
            'is_carton_only' => $this->resource->isCartonOnly(),
            'units_per_carton_locked' => $hasLockedFlag
                ? (bool) $this->resource->getAttribute('units_per_carton_locked')
                : $this->resource->hasInventoryOrHistory(),
            'active_distributor_clearances_count' => $hasDistClearancesCount
                ? (int) $this->resource->getAttribute('active_distributor_clearances_count')
                : 0,
            'carton_price' => number_format((float) $this->carton_price, 2, '.', ''),
            'small_unit_price' => number_format((float) $this->small_unit_price, 2, '.', ''),
            'currency_code' => strtoupper(trim((string) ($this->currency_code ?: 'SAR'))),
            'is_active' => (bool) $this->is_active,
            'has_clearance' => $hasClearance,
            'clearance_carton_price' => $hasClearance ? number_format((float) $activeClearance->clearance_carton_price, 2, '.', '') : null,
            'clearance_max_cartons' => $maxCartons,
            'clearance_remaining_cartons' => $remainingCartons,
            'clearance_ends_at' => $hasClearance ? $activeClearance->ends_at?->copy()->setTimezone('Asia/Aden')->toIso8601String() : null,
            'updated_at' => $this->updated_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
        ];
    }
}
