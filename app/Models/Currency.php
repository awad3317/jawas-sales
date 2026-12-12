<?php

namespace App\Models;

use App\Support\CurrencyMath;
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
        'rate_mode',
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
     * Convert an amount in this currency into the base currency (SAR).
     */
    public function convertToBase(float|int|string $amount): string
    {
        $converted = CurrencyMath::toSar(
            (float) $amount,
            (string) $this->code,
            (float) $this->exchange_rate,
            $this->rate_mode ? (string) $this->rate_mode : null,
        );

        return number_format($converted, 2, '.', '');
    }

    /**
     * Convert an amount from base currency (SAR) into this currency.
     */
    public function convertFromBase(float|int|string $amountSar, bool $roundYerTo100 = false): string
    {
        $converted = CurrencyMath::fromSar(
            (float) $amountSar,
            (string) $this->code,
            (float) $this->exchange_rate,
            $this->rate_mode ? (string) $this->rate_mode : null,
            $roundYerTo100,
        );

        return number_format($converted, 2, '.', '');
    }

    public function resolvedRateMode(): string
    {
        return CurrencyMath::rateModeFor(
            (string) $this->code,
            $this->rate_mode ? (string) $this->rate_mode : null,
            (bool) $this->is_base,
        );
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

    public function rateHistories(): HasMany
    {
        return $this->hasMany(CurrencyRateHistory::class, 'currency_code', 'code');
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
