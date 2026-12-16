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
        'currency_code',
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

    /**
     * Normalize a paper invoice number (trim whitespace, convert Arabic/Eastern digits to 0-9, uppercase).
     */
    public static function normalizePaperInvoiceNumber(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        $normalized = preg_replace('/^\s+|\s+$/u', '', $value) ?? trim($value);

        $arabicIndic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $easternArabic = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $western = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        $normalized = str_replace($arabicIndic, $western, $normalized);
        $normalized = str_replace($easternArabic, $western, $normalized);

        return mb_strtoupper($normalized, 'UTF-8');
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

    public function items(): HasMany
    {
        return $this->hasMany(CustodyItem::class);
    }
}
