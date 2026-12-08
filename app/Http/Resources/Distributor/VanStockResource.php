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
            'quantity_base_units' => (int) $this->quantity_base_units,
            'cartons' => $parts['cartons'],
            'packets' => $parts['packets'],
            'formatted' => $this->formatStock(),
            'updated_at' => $this->updated_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
        ];
    }
}
