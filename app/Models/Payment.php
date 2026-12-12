<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'client_uuid',
        'receipt_number',
        'distributor_id',
        'customer_id',
        'settlement_cycle_id',
        'invoice_id',
        'currency_code',
        'target_currency_code',
        'exchange_rate',
        'amount_original',
        'amount_base',
        'amount_sar',
        'target_amount',
        'note',
        'print_count',
        'device_created_at',
        'synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'exchange_rate' => 'decimal:4',
            'amount_original' => 'decimal:2',
            'amount_base' => 'decimal:2',
            'amount_sar' => 'decimal:2',
            'target_amount' => 'decimal:2',
            'print_count' => 'integer',
            'device_created_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributor_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function settlementCycle(): BelongsTo
    {
        return $this->belongsTo(SettlementCycle::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }
}
