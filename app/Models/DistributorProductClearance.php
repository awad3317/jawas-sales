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
        'max_cartons',
        'used_cartons',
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
            'max_cartons' => 'integer',
            'used_cartons' => 'integer',
            'is_active' => 'boolean',
            'deactivated_at' => 'datetime',
        ];
    }

    /**
     * Remaining major units allowed under this distributor-specific clearance.
     */
    public function remainingCartons(): int
    {
        return max(0, (int) $this->max_cartons - (int) $this->used_cartons);
    }

    /**
     * Scope only active clearances that still have remaining major units.
     *
     * @param  Builder<DistributorProductClearance>  $query
     * @return Builder<DistributorProductClearance>
     */
    public function scopeActiveAvailable(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->whereColumn('used_cartons', '<', 'max_cartons');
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
