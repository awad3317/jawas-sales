<?php

namespace App\Http\Resources\Distributor;

use App\Models\CustodyItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CustodyItem
 */
class CustodyItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'custody_id' => $this->custody_id,
            'product_id' => $this->product_id,
            'product_name' => $this->whenLoaded('product', fn (): ?string => $this->product?->name),
            'sku' => $this->whenLoaded('product', fn (): ?string => $this->product?->sku),
            'currency_code' => $this->whenLoaded(
                'product',
                fn (): string => (string) ($this->product?->currency_code ?: 'SAR')
            ),
            'major_unit_name' => $this->whenLoaded(
                'product',
                fn (): string => $this->product !== null ? $this->product->majorUnitName() : 'كرتون'
            ),
            'large_unit_name' => $this->whenLoaded(
                'product',
                fn (): string => $this->product !== null ? $this->product->majorUnitName() : 'كرتون'
            ),
            'small_unit_name' => $this->whenLoaded(
                'product',
                fn (): string => (string) ($this->product?->small_unit_name ?: 'باكت')
            ),
            'units_per_carton' => $this->whenLoaded(
                'product',
                fn (): ?int => $this->product !== null ? (int) $this->product->units_per_carton : null
            ),
            'is_carton_only' => $this->whenLoaded(
                'product',
                fn (): bool => $this->product !== null ? $this->product->isCartonOnly() : false
            ),
            'cartons_qty' => (int) $this->cartons_qty,
            'small_units_qty' => (int) $this->small_units_qty,
            'base_units_qty' => (int) $this->base_units_qty,
            'carton_price_snapshot' => $this->carton_price_snapshot,
            'small_unit_price_snapshot' => $this->small_unit_price_snapshot,
            'line_total' => $this->line_total,
        ];
    }
}
