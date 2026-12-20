<?php

namespace App\Http\Resources\Distributor;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $majorUnit = $this->resource->majorUnitName();
        $attrs = $this->resource->getAttributes();
        $hasEffectiveClearance = array_key_exists('effective_is_clearance_active', $attrs);

        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'sku' => $this->sku,
            'major_unit_name' => $majorUnit,
            'name' => $this->name,
            'small_unit_name' => $this->small_unit_name,
            'large_unit_name' => $majorUnit,
            'units_per_carton' => (int) $this->units_per_carton,
            'is_carton_only' => $this->resource->isCartonOnly(),
            'small_unit_price' => $this->small_unit_price,
            'carton_price' => $this->carton_price,
            'currency_code' => strtoupper(trim((string) ($this->currency_code ?: 'SAR'))),
            'effective_is_clearance_active' => $hasEffectiveClearance ? (bool) $attrs['effective_is_clearance_active'] : false,
            'effective_clearance_carton_price' => $hasEffectiveClearance ? $attrs['effective_clearance_carton_price'] : null,
            'effective_clearance_unit_price' => $hasEffectiveClearance ? ($attrs['effective_clearance_unit_price'] ?? null) : null,
            'clearance_scope' => $hasEffectiveClearance ? ($attrs['clearance_scope'] ?? null) : null,
            'clearance_allows_small_units' => $hasEffectiveClearance ? (bool) ($attrs['clearance_allows_small_units'] ?? false) : false,
            'clearance_max_cartons' => $hasEffectiveClearance ? ($attrs['clearance_max_cartons'] ?? null) : null,
            'clearance_remaining_cartons' => $hasEffectiveClearance ? ($attrs['clearance_remaining_cartons'] ?? null) : null,
            'clearance_max_base_units' => $hasEffectiveClearance ? ($attrs['clearance_max_base_units'] ?? null) : null,
            'clearance_remaining_base_units' => $hasEffectiveClearance ? ($attrs['clearance_remaining_base_units'] ?? null) : null,
            'clearance_remaining_cartons_part' => $hasEffectiveClearance ? ($attrs['clearance_remaining_cartons_part'] ?? null) : null,
            'clearance_remaining_units_part' => $hasEffectiveClearance ? ($attrs['clearance_remaining_units_part'] ?? null) : null,
            'clearance_reason' => $hasEffectiveClearance ? ($attrs['clearance_reason'] ?? null) : null,
            'clearance_discounts' => ClearanceDiscountResource::collection(
                $this->whenLoaded('clearanceDiscounts')
            ),
        ];
    }
}
