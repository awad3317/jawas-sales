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
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'sku' => $this->sku,
            'name' => $this->name,
            'small_unit_name' => $this->small_unit_name,
            'large_unit_name' => $this->large_unit_name,
            'units_per_carton' => (int) $this->units_per_carton,
            'is_carton_only' => $this->resource->isCartonOnly(),
            'small_unit_price' => $this->small_unit_price,
            'carton_price' => $this->carton_price,
            'clearance_discounts' => ClearanceDiscountResource::collection(
                $this->whenLoaded('clearanceDiscounts')
            ),
        ];
    }
}
