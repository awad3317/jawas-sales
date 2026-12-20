<?php

namespace App\Http\Resources\Distributor;

use App\Models\InvoiceItem;
use App\Services\SalesReturnService;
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
        $product = $this->relationLoaded('product') ? $this->product : null;
        $unitsPerCarton = max(1, (int) ($product?->units_per_carton ?? 12));

        $largeUnitName = $product !== null ? $product->majorUnitName() : 'كرتون';
        $smallUnitName = ($product !== null && trim((string) $product->small_unit_name) !== '')
            ? trim((string) $product->small_unit_name)
            : 'حبة';

        // Resolve effective carton & small-unit prices, falling back cleanly for legacy/seeded rows
        $cartonPrice = (float) $this->carton_price_snapshot;
        if ($cartonPrice <= 0.0) {
            if ($this->unit_type === 'carton' && (float) $this->unit_price_snapshot > 0.0) {
                $cartonPrice = (float) $this->unit_price_snapshot;
            } elseif ($product !== null && (float) $product->carton_price > 0.0) {
                $cartonPrice = (float) $product->carton_price;
            }
        }

        $smallUnitPrice = (float) $this->small_unit_price_snapshot;
        if ($smallUnitPrice <= 0.0) {
            if ($this->unit_type === 'small' && (float) $this->unit_price_snapshot > 0.0) {
                $smallUnitPrice = (float) $this->unit_price_snapshot;
            } elseif ($product !== null && (float) $product->small_unit_price > 0.0) {
                $smallUnitPrice = (float) $product->small_unit_price;
            }
        }

        $cartonsQty = (int) $this->cartons_qty;
        $smallUnitsQty = (int) $this->small_units_qty;
        $baseUnits = (int) $this->base_units_deducted;
        $legacyQty = (int) $this->quantity;
        $lineTotal = (float) $this->line_total_base;

        // Legacy/seeded fallback when cartons_qty and small_units_qty are both 0
        if ($cartonsQty === 0 && $smallUnitsQty === 0) {
            if ($this->unit_type === 'small' && $legacyQty > 0) {
                $smallUnitsQty = $legacyQty;
            } elseif ($this->unit_type === 'carton' && $legacyQty > 0 && ($baseUnits === 0 || $baseUnits === ($legacyQty * $unitsPerCarton))) {
                $cartonsQty = $legacyQty;
            } elseif ($baseUnits > 0) {
                $cartonsQty = intdiv($baseUnits, $unitsPerCarton);
                $smallUnitsQty = $baseUnits % $unitsPerCarton;
            } elseif ($legacyQty > 0) {
                $cartonsQty = intdiv($legacyQty, $unitsPerCarton);
                $smallUnitsQty = $legacyQty % $unitsPerCarton;
            } elseif ($lineTotal > 0.0) {
                [$cartonsQty, $smallUnitsQty] = $this->inferQuantitiesFromLineTotal(
                    $lineTotal,
                    $cartonPrice,
                    $smallUnitPrice,
                    $unitsPerCarton
                );
            }
        }

        $effectiveBaseUnits = $baseUnits > 0
            ? $baseUnits
            : (($cartonsQty * $unitsPerCarton) + $smallUnitsQty);

        $formattedCartonSnapshot = (float) $this->carton_price_snapshot > 0.0
            ? $this->carton_price_snapshot
            : number_format($cartonPrice, 2, '.', '');

        $formattedSmallSnapshot = (float) $this->small_unit_price_snapshot > 0.0
            ? $this->small_unit_price_snapshot
            : number_format($smallUnitPrice, 2, '.', '');

        $returnedBaseUnits = $this->resource->getAttribute('returned_base_units') !== null
            ? max(0, (int) $this->resource->getAttribute('returned_base_units'))
            : ($this->relationLoaded('returnItems') ? (int) $this->returnItems->sum('total_base_units') : 0);
        $remainingReturnableBase = max(0, $effectiveBaseUnits - $returnedBaseUnits);
        $pricing = SalesReturnService::extractEffectiveItemPricing($this->resource, $product);

        return [
            'id' => $this->id,
            'invoice_id' => $this->invoice_id,
            'product_id' => $this->product_id,
            'product_name' => $product !== null ? $product->name : "صنف #{$this->product_id}",
            'sku' => $this->whenLoaded('product', fn (): ?string => $this->product?->sku),
            'currency_code' => $pricing['currency_code'],
            'major_unit_name' => $largeUnitName,
            'large_unit_name' => $largeUnitName,
            'small_unit_name' => $smallUnitName,
            'units_per_carton' => $unitsPerCarton,
            'is_carton_only' => $product !== null ? $product->isCartonOnly() : ($unitsPerCarton === 1),
            'unit_type' => $this->unit_type,
            'cartons_qty' => $cartonsQty,
            'small_units_qty' => $smallUnitsQty,
            'base_units_qty' => $effectiveBaseUnits,
            'base_units_deducted' => $effectiveBaseUnits,
            'returned_base_units' => $returnedBaseUnits,
            'remaining_returnable_base_units' => $remainingReturnableBase,
            'carton_price' => round($cartonPrice, 2),
            'small_unit_price' => round($smallUnitPrice, 2),
            'effective_carton_price' => number_format($pricing['effective_carton_price'], 2, '.', ''),
            'effective_small_unit_price' => number_format($pricing['effective_small_unit_price'], 2, '.', ''),
            'carton_price_snapshot' => $formattedCartonSnapshot,
            'small_unit_price_snapshot' => $formattedSmallSnapshot,
            'is_clearance' => (bool) $this->is_clearance,
            'clearance_discount_applied' => (bool) $this->is_clearance,
            'clearance_discount_id' => $this->clearance_discount_id,
            'distributor_clearance_id' => $this->distributor_clearance_id,
            'discount_amount' => $this->discount_amount_base,
            'discount_amount_base' => $this->discount_amount_base,
            'total_price' => $this->line_total_base,
            'line_total' => $this->line_total_base,
            'line_total_base' => $this->line_total_base,
        ];
    }

    /**
     * Infer cartons and small units from line_total_base when all stored quantity columns are 0.
     *
     * @return array{0: int, 1: int}
     */
    private function inferQuantitiesFromLineTotal(
        float $lineTotal,
        float $cartonPrice,
        float $smallUnitPrice,
        int $unitsPerCarton
    ): array {
        if ($cartonPrice > 0.0) {
            $maxCartons = (int) floor(($lineTotal + 0.01) / $cartonPrice);
            for ($c = $maxCartons; $c >= 0; $c--) {
                $rem = round($lineTotal - ($c * $cartonPrice), 2);
                if (abs($rem) < 0.01) {
                    return [$c, 0];
                }
                if ($smallUnitPrice > 0.0) {
                    $smallCandidate = (int) round($rem / $smallUnitPrice);
                    if ($smallCandidate > 0 && abs($rem - ($smallCandidate * $smallUnitPrice)) < 0.01) {
                        return [$c, $smallCandidate];
                    }
                }
            }
        }

        if ($smallUnitPrice > 0.0) {
            $units = (int) round($lineTotal / $smallUnitPrice);
            if ($units > 0) {
                return [intdiv($units, $unitsPerCarton), $units % $unitsPerCarton];
            }
        }

        return [0, 0];
    }
}
