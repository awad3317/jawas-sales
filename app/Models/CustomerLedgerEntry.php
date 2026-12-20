<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerLedgerEntry extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'customer_id',
        'customer_account_id',
        'distributor_id',
        'settlement_cycle_id',
        'entry_type',
        'reference_id',
        'currency_code',
        'exchange_rate',
        'amount_original',
        'debit',
        'credit',
        'balance_after',
        'note',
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
            'exchange_rate' => 'decimal:4',
            'amount_original' => 'decimal:2',
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'device_created_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function customerAccount(): BelongsTo
    {
        return $this->belongsTo(CustomerAccount::class);
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributor_id');
    }

    public function settlementCycle(): BelongsTo
    {
        return $this->belongsTo(SettlementCycle::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'reference_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'reference_id');
    }

    public function salesReturn(): BelongsTo
    {
        return $this->belongsTo(SalesReturn::class, 'reference_id');
    }
}
