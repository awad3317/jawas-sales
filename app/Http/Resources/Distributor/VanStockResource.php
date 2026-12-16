<?php

namespace App\Http\Resources\Distributor;

use App\Models\VanStock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin VanStock
 */
class VanStockResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $parts = $this->splitBaseUnits();

        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_name' => $this->whenLoaded('product', fn (): ?string => $this->product?->name),
            'currency_code' => $this->whenLoaded(
                'product',
                fn (): string => strtoupper(trim((string) ($this->product?->currency_code ?: 'SAR')))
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
                fn (): int => max(1, (int) ($this->product?->units_per_carton ?? 1))
            ),
            'is_carton_only' => $this->whenLoaded(
                'product',
                fn (): bool => $this->product !== null ? $this->product->isCartonOnly() : false
            ),
            'quantity_base_units' => (int) $this->quantity_base_units,
            'cartons' => $parts['cartons'],
            'packets' => $parts['packets'],
            'formatted' => $this->formatStock(),
            'updated_at' => $this->updated_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
        ];
    }
}
