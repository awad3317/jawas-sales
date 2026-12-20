<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DistributorProductClearance extends Model
{
    protected $fillable = [
        'distributor_id',
        'product_id',
        'settlement_cycle_id',
        'clearance_price',
        'clearance_unit_price',
        'max_cartons',
        'max_base_units',
        'used_cartons',
        'used_base_units',
        'reason',
        'is_active',
        'created_by',
        'deactivated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'clearance_price' => 'decimal:2',
            'clearance_unit_price' => 'decimal:2',
            'max_cartons' => 'integer',
            'max_base_units' => 'integer',
            'used_cartons' => 'integer',
            'used_base_units' => 'integer',
            'is_active' => 'boolean',
            'deactivated_at' => 'datetime',
        ];
    }

    /**
     * Effective maximum clearance quota expressed in base (small) units.
     */
    public function effectiveMaxBaseUnits(int $upc = 1): int
    {
        $safeUpc = max(1, $upc);
        if ($this->max_base_units !== null && (int) $this->max_base_units > 0) {
            return (int) $this->max_base_units;
        }

        return max(0, (int) $this->max_cartons * $safeUpc);
    }

    /**
     * Effective consumed clearance quota expressed in base (small) units.
     */
    public function effectiveUsedBaseUnits(int $upc = 1): int
    {
        $safeUpc = max(1, $upc);
        if ($this->max_base_units !== null) {
            return max(0, (int) $this->used_base_units);
        }

        return max((int) $this->used_base_units, (int) $this->used_cartons * $safeUpc);
    }

    /**
     * Remaining base (small) units allowed under this distributor-specific clearance.
     */
    public function remainingBaseUnits(int $upc = 1): int
    {
        return max(0, $this->effectiveMaxBaseUnits($upc) - $this->effectiveUsedBaseUnits($upc));
    }

    /**
     * Effective clearance price per single small unit / packet.
     */
    public function effectiveClearanceUnitPrice(Product $product): float
    {
        if ($product->isCartonOnly()) {
            return round((float) $this->clearance_price, 2);
        }

        if ($this->clearance_unit_price !== null && (float) $this->clearance_unit_price > 0.0) {
            return round((float) $this->clearance_unit_price, 2);
        }

        $upc = max(1, (int) $product->units_per_carton);

        return round((float) $this->clearance_price / $upc, 2);
    }

    /**
     * Split remaining base units into whole cartons and remaining small units.
     *
     * @return array{remaining_cartons_part: int, remaining_units_part: int}
     */
    public function splitRemainingUnits(int $upc = 1): array
    {
        $safeUpc = max(1, $upc);
        $rem = $this->remainingBaseUnits($safeUpc);

        return [
            'remaining_cartons_part' => intdiv($rem, $safeUpc),
            'remaining_units_part' => $rem % $safeUpc,
        ];
    }

    /**
     * Split maximum base units into whole cartons and small units.
     *
     * @return array{max_cartons_part: int, max_units_part: int}
     */
    public function splitMaxUnits(int $upc = 1): array
    {
        $safeUpc = max(1, $upc);
        $max = $this->effectiveMaxBaseUnits($safeUpc);

        return [
            'max_cartons_part' => intdiv($max, $safeUpc),
            'max_units_part' => $max % $safeUpc,
        ];
    }

    /**
     * Remaining major units allowed under this distributor-specific clearance.
     */
    public function remainingCartons(?int $upc = null): int
    {
        if ($upc !== null && $upc > 0 && $this->max_base_units !== null) {
            return intdiv($this->remainingBaseUnits($upc), $upc);
        }

        if ($this->max_base_units !== null && $this->relationLoaded('product') && $this->product !== null) {
            $prodUpc = max(1, (int) $this->product->units_per_carton);

            return intdiv($this->remainingBaseUnits($prodUpc), $prodUpc);
        }

        return max(0, (int) $this->max_cartons - (int) $this->used_cartons);
    }

    /**
     * Scope only active clearances that still have remaining quota.
     *
     * @param  Builder<DistributorProductClearance>  $query
     * @return Builder<DistributorProductClearance>
     */
    public function scopeActiveAvailable(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function (Builder $q): void {
                $q->where(function (Builder $sub): void {
                    $sub->whereNotNull('max_base_units')
                        ->whereColumn('used_base_units', '<', 'max_base_units');
                })->orWhere(function (Builder $sub): void {
                    $sub->whereNull('max_base_units')
                        ->whereColumn('used_cartons', '<', 'max_cartons');
                });
            });
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributor_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function settlementCycle(): BelongsTo
    {
        return $this->belongsTo(SettlementCycle::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'distributor_clearance_id');
    }
}
