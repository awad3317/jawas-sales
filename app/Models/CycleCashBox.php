<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CycleCashBox extends Model
{
    protected $fillable = [
        'settlement_cycle_id',
        'currency_code',
        'expected_amount',
        'delivered_amount',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expected_amount' => 'decimal:2',
            'delivered_amount' => 'decimal:2',
        ];
    }

    public function settlementCycle(): BelongsTo
    {
        return $this->belongsTo(SettlementCycle::class);
    }
}
