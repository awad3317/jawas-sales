<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'distributor_id',
        'product_id',
        'settlement_cycle_id',
        'movement_type',
        'reference_type',
        'reference_id',
        'quantity_change',
        'balance_after',
        'device_created_at',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reference_id' => 'integer',
            'quantity_change' => 'integer',
            'balance_after' => 'integer',
            'device_created_at' => 'datetime',
            'created_at' => 'datetime',
        ];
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
}
