<?php

namespace App\Http\Resources\Distributor;

use App\Models\InvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin InvoiceItem
 */
class InvoiceItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_id' => $this->invoice_id,
            'product_id' => $this->product_id,
            'product_name' => $this->whenLoaded('product', fn (): ?string => $this->product?->name),
            'sku' => $this->whenLoaded('product', fn (): ?string => $this->product?->sku),
            'large_unit_name' => $this->whenLoaded('product', fn (): ?string => $this->product?->large_unit_name),
            'small_unit_name' => $this->whenLoaded('product', fn (): ?string => $this->product?->small_unit_name),
            'units_per_carton' => $this->whenLoaded(
                'product',
                fn (): ?int => $this->product !== null ? (int) $this->product->units_per_carton : null
            ),
            'unit_type' => $this->unit_type,
            'cartons_qty' => (int) $this->cartons_qty,
            'small_units_qty' => (int) $this->small_units_qty,
            'base_units_qty' => (int) $this->base_units_deducted,
            'base_units_deducted' => (int) $this->base_units_deducted,
            'carton_price_snapshot' => $this->carton_price_snapshot,
            'small_unit_price_snapshot' => $this->small_unit_price_snapshot,
            'is_clearance' => (bool) $this->is_clearance,
            'clearance_discount_applied' => (bool) $this->is_clearance,
            'clearance_discount_id' => $this->clearance_discount_id,
            'discount_amount' => $this->discount_amount_base,
            'discount_amount_base' => $this->discount_amount_base,
            'line_total' => $this->line_total_base,
            'line_total_base' => $this->line_total_base,
        ];
    }
}
