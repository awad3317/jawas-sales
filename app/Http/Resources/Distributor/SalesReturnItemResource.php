<?php

namespace App\Http\Resources\Distributor;

use App\Models\SalesReturnItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SalesReturnItem
 */
class SalesReturnItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $product = $this->relationLoaded('product') ? $this->product : null;
        $majorUnit = $product !== null ? $product->majorUnitName() : 'كرتون';
        $smallUnit = ($product !== null && trim((string) $product->small_unit_name) !== '')
            ? trim((string) $product->small_unit_name)
            : 'باكت';

        return [
            'id' => (int) $this->id,
            'sales_return_id' => (int) $this->sales_return_id,
            'invoice_item_id' => (int) $this->invoice_item_id,
            'product_id' => (int) $this->product_id,
            'product_name' => $product !== null ? $product->name : "صنف #{$this->product_id}",
            'sku' => $product?->sku,
            'major_unit_name' => $majorUnit,
            'small_unit_name' => $smallUnit,
            'currency_code' => strtoupper(trim((string) ($this->currency_code ?: 'SAR'))),
            'cartons_qty' => (int) $this->cartons_qty,
            'small_units_qty' => (int) $this->small_units_qty,
            'units_per_carton_snapshot' => (int) $this->units_per_carton_snapshot,
            'total_base_units' => (int) $this->total_base_units,
            'effective_carton_price' => number_format((float) $this->effective_carton_price, 2, '.', ''),
            'effective_small_unit_price' => number_format((float) $this->effective_small_unit_price, 2, '.', ''),
            'line_total' => number_format((float) $this->line_total, 2, '.', ''),
        ];
    }
}
