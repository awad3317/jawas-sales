<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Custody extends Model
{
    protected $fillable = [
        'client_uuid',
        'distributor_id',
        'settlement_cycle_id',
        'paper_invoice_number',
        'paper_invoice_total',
        'calculated_total',
        'is_matched',
        'paper_photo_path',
        'is_locked',
        'device_created_at',
        'synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'paper_invoice_total' => 'decimal:2',
            'calculated_total' => 'decimal:2',
            'is_matched' => 'boolean',
            'is_locked' => 'boolean',
            'device_created_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributor_id');
    }

    public function settlementCycle(): BelongsTo
    {
        return $this->belongsTo(SettlementCycle::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CustodyItem::class);
    }
}
