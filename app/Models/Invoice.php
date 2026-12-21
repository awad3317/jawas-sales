<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'client_uuid',
        'checkout_group_uuid',
        'invoice_number',
        'offline_reference',
        'distributor_id',
        'customer_id',
        'customer_account_id',
        'settlement_cycle_id',
        'payment_type',
        'currency_code',
        'exchange_rate',
        'subtotal_base',
        'discount_total_base',
        'grand_total_original',
        'grand_total_base',
        'paid_amount_original',
        'paid_amount_base',
        'remaining_credit_base',
        'print_count',
        'reprint_count',
        'gps_lat',
        'gps_lng',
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
            'subtotal_base' => 'decimal:2',
            'discount_total_base' => 'decimal:2',
            'grand_total_original' => 'decimal:2',
            'grand_total_base' => 'decimal:2',
            'paid_amount_original' => 'decimal:2',
            'paid_amount_base' => 'decimal:2',
            'remaining_credit_base' => 'decimal:2',
            'print_count' => 'integer',
            'reprint_count' => 'integer',
            'gps_lat' => 'decimal:7',
            'gps_lng' => 'decimal:7',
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

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function salesReturns(): HasMany
    {
        return $this->hasMany(SalesReturn::class);
    }
}
