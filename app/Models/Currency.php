<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Currency extends Model
{
    public const CREATED_AT = null;

    protected $primaryKey = 'code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'code',
        'name_ar',
        'symbol',
        'is_base',
        'exchange_rate',
        'is_active',
        'updated_by',
        'updated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_base' => 'boolean',
            'exchange_rate' => 'decimal:4',
            'is_active' => 'boolean',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Convert an amount in this currency into the base currency (YER).
     */
    public function convertToBase(float|int|string $amount): string
    {
        $converted = (float) $amount * (float) $this->exchange_rate;

        return number_format($converted, 2, '.', '');
    }

    /**
     * Return monotonic rates version based on exchange_rate_logs sequence.
     */
    public static function ratesVersion(): int
    {
        return (int) (ExchangeRateLog::query()->max('id') ?? 1);
    }

    public function updatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Resolve currency codes case-insensitively during route model binding.
     */
    public function resolveRouteBinding($value, $field = null): ?self
    {
        $column = $field ?? $this->getRouteKeyName();
        $lookup = $column === 'code' ? strtoupper(trim((string) $value)) : $value;

        return $this->where($column, $lookup)->first();
    }

    public function exchangeRateLogs(): HasMany
    {
        return $this->hasMany(ExchangeRateLog::class, 'currency_code', 'code');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'currency_code', 'code');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'currency_code', 'code');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(CustomerLedgerEntry::class, 'currency_code', 'code');
    }
}
