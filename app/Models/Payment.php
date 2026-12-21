<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'client_uuid',
        'receipt_number',
        'offline_reference',
        'distributor_id',
        'customer_id',
        'customer_account_id',
        'settlement_cycle_id',
        'invoice_id',
        'currency_code',
        'paid_currency_code',
        'paid_amount',
        'exchange_rate',
        'amount_original',
        'amount_base',
        'account_amount',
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
            'paid_amount' => 'decimal:2',
            'exchange_rate' => 'decimal:4',
            'amount_original' => 'decimal:2',
            'amount_base' => 'decimal:2',
            'account_amount' => 'decimal:2',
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

    public function customerAccount(): BelongsTo
    {
        return $this->belongsTo(CustomerAccount::class);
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

    public function paidCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'paid_currency_code', 'code');
    }
}
