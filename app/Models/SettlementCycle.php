<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SettlementCycle extends Model
{
    protected $fillable = [
        'distributor_id',
        'opened_by',
        'status',
        'opened_at',
        'closed_at',
        'closed_by',
        'expected_cash',
        'received_cash',
        'cash_variance',
        'delivered_cash_yer',
        'delivered_cash_sar',
        'delivered_cash_usd',
        'cash_breakdown',
        'remaining_stock_action',
        'remaining_stock_value_yer',
        'remaining_stock_snapshot',
        'carried_over_from_cycle_id',
        'carried_over_to_cycle_id',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'expected_cash' => 'decimal:2',
            'received_cash' => 'decimal:2',
            'cash_variance' => 'decimal:2',
            'delivered_cash_yer' => 'decimal:2',
            'delivered_cash_sar' => 'decimal:2',
            'delivered_cash_usd' => 'decimal:2',
            'cash_breakdown' => 'array',
            'remaining_stock_value_yer' => 'decimal:2',
            'remaining_stock_snapshot' => 'array',
        ];
    }

    public function carriedOverFromCycle(): BelongsTo
    {
        return $this->belongsTo(self::class, 'carried_over_from_cycle_id');
    }

    public function carriedOverToCycle(): BelongsTo
    {
        return $this->belongsTo(self::class, 'carried_over_to_cycle_id');
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributor_id');
    }

    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function closedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function distributorClearances(): HasMany
    {
        return $this->hasMany(DistributorProductClearance::class);
    }

    public function custodies(): HasMany
    {
        return $this->hasMany(Custody::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function customerLedgerEntries(): HasMany
    {
        return $this->hasMany(CustomerLedgerEntry::class);
    }
}
