<?php

namespace App\Models;

use App\Support\CurrencyMath;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CurrencyRateHistory extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'currency_code',
        'rate',
        'rate_mode',
        'effective_from',
        'effective_to',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rate' => 'decimal:4',
            'effective_from' => 'datetime',
            'effective_to' => 'datetime',
        ];
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getCurrencyIdAttribute(): string
    {
        return (string) $this->currency_code;
    }

    /**
     * Record a new effective exchange rate and close any previously open rate window.
     */
    public static function recordRateChange(
        Currency $currency,
        ?int $actorId = null,
        ?CarbonInterface $effectiveAt = null,
    ): self {
        $timestamp = $effectiveAt ?? now();
        $code = strtoupper(trim((string) $currency->code));
        $mode = CurrencyMath::rateModeFor(
            $code,
            $currency->rate_mode ? (string) $currency->rate_mode : null,
            (bool) $currency->is_base,
        );

        self::query()
            ->where('currency_code', $code)
            ->whereNull('effective_to')
            ->update(['effective_to' => $timestamp]);

        return self::query()->create([
            'currency_code' => $code,
            'rate' => number_format((float) $currency->exchange_rate, 4, '.', ''),
            'rate_mode' => $mode,
            'effective_from' => $timestamp,
            'effective_to' => null,
            'created_by' => $actorId,
        ]);
    }

    /**
     * Check whether a rate was active for this currency at any point overlapping [$windowStart, $windowEnd].
     */
    public static function findOverlappingRate(
        string $currencyCode,
        float $submittedRate,
        CarbonInterface $windowStart,
        CarbonInterface $windowEnd,
    ): ?self {
        $code = strtoupper(trim($currencyCode));
        $normalizedSubmitted = round($submittedRate, 4);

        $candidates = self::query()
            ->where('currency_code', $code)
            ->where('effective_from', '<=', $windowEnd)
            ->where(function ($query) use ($windowStart): void {
                $query->whereNull('effective_to')
                    ->orWhere('effective_to', '>=', $windowStart);
            })
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->get();

        foreach ($candidates as $candidate) {
            if (abs((float) $candidate->rate - $normalizedSubmitted) < 0.0001) {
                return $candidate;
            }
        }

        return null;
    }
}
