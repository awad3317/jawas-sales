<?php

namespace App\Support;

use InvalidArgumentException;

final class CurrencyMath
{
    public const string BASE_CURRENCY = 'SAR';

    public const string MODE_BASE = 'base';

    public const string MODE_UNITS_PER_SAR = 'units_per_sar';

    public const string MODE_SAR_PER_UNIT = 'sar_per_unit';

    /**
     * Resolve the exchange rate direction mode for a currency.
     */
    public static function rateModeFor(string $currencyCode, ?string $storedMode = null, bool $isBase = false): string
    {
        $code = strtoupper(trim($currencyCode));

        if ($isBase || $code === self::BASE_CURRENCY) {
            return self::MODE_BASE;
        }

        if (in_array($storedMode, [self::MODE_UNITS_PER_SAR, self::MODE_SAR_PER_UNIT], true)) {
            return $storedMode;
        }

        if ($code === 'YER') {
            return self::MODE_UNITS_PER_SAR;
        }

        return self::MODE_SAR_PER_UNIT;
    }

    /**
     * Half-Down-at-50 rounding to the nearest 100 YER.
     *
     * Examples:
     * - 3350.00 -> 3300.00
     * - 3350.01 -> 3400.00
     * - 3355.00 -> 3400.00
     * - 80.00 -> 80.00
     */
    public static function roundYerHalfDownTo100(float $exactYer): float
    {
        if ($exactYer <= 0.0) {
            return 0.0;
        }

        $exactRounded = round($exactYer, 2);
        if ($exactRounded < 100.0) {
            return (float) round($exactRounded, 0, PHP_ROUND_HALF_DOWN);
        }

        $base = floor(($exactRounded + 0.0001) / 100.0) * 100.0;
        $remainder = round($exactRounded - $base, 2);

        return (float) ($remainder > 50.0 ? ($base + 100.0) : $base);
    }

    /**
     * Convert an amount in the given currency into base SAR.
     */
    public static function toSar(float $amount, string $currencyCode, float $rate, ?string $rateMode = null): float
    {
        if ($amount <= 0.0) {
            return 0.0;
        }

        $code = strtoupper(trim($currencyCode));
        $mode = self::rateModeFor($code, $rateMode, $code === self::BASE_CURRENCY);

        if ($mode === self::MODE_BASE) {
            return round($amount, 2);
        }

        if ($rate <= 0.0) {
            throw new InvalidArgumentException('Exchange rate must be greater than zero.');
        }

        if ($mode === self::MODE_UNITS_PER_SAR) {
            return round($amount / $rate, 2);
        }

        return round($amount * $rate, 2);
    }

    /**
     * Convert a base SAR amount into the given currency.
     */
    public static function fromSar(
        float $amountSar,
        string $currencyCode,
        float $rate,
        ?string $rateMode = null,
        bool $roundYerTo100 = false,
    ): float {
        if ($amountSar <= 0.0) {
            return 0.0;
        }

        $code = strtoupper(trim($currencyCode));
        $mode = self::rateModeFor($code, $rateMode, $code === self::BASE_CURRENCY);

        if ($mode === self::MODE_BASE) {
            return round($amountSar, 2);
        }

        if ($rate <= 0.0) {
            throw new InvalidArgumentException('Exchange rate must be greater than zero.');
        }

        $converted = $mode === self::MODE_UNITS_PER_SAR
            ? round($amountSar * $rate, 2)
            : round($amountSar / $rate, 2);

        if ($roundYerTo100 && $code === 'YER') {
            return self::roundYerHalfDownTo100($converted);
        }

        return $converted;
    }

    /**
     * Calculate exact, payable (Half-Down-at-50 to 100 YER), and rounding difference for YER settlement.
     *
     * @return array{exact_yer: float, payable_yer: float, rounding_diff_yer: float}
     */
    public static function calculateYerCashSettlement(float $amountSar, float $yerRate): array
    {
        if ($yerRate <= 0.0) {
            throw new InvalidArgumentException('YER exchange rate must be greater than zero.');
        }

        $exactYer = round(max(0.0, $amountSar) * $yerRate, 2);
        $payableYer = self::roundYerHalfDownTo100($exactYer);
        $roundingDiffYer = round($payableYer - $exactYer, 2);

        return [
            'exact_yer' => $exactYer,
            'payable_yer' => $payableYer,
            'rounding_diff_yer' => $roundingDiffYer,
        ];
    }

    /**
     * Format exchange rates consistently to 2 decimal places.
     */
    public static function formatRate(float $rate): string
    {
        return number_format($rate, 2, '.', '');
    }

    /**
     * Format human-readable rate relation against SAR.
     */
    public static function formatRateRelation(string $currencyCode, float $rate, ?string $rateMode = null): string
    {
        $code = strtoupper(trim($currencyCode));
        $mode = self::rateModeFor($code, $rateMode, $code === self::BASE_CURRENCY);
        $formatted = self::formatRate($rate);

        if ($mode === self::MODE_BASE) {
            return '1 ر.س = 1.00 ر.س';
        }

        if ($mode === self::MODE_UNITS_PER_SAR) {
            return "1 ر.س = {$formatted} ".self::currencySymbol($code);
        }

        return '1 '.self::currencySymbol($code)." = {$formatted} ر.س";
    }

    /**
     * Arabic currency symbol for a code.
     */
    public static function currencySymbol(string $code): string
    {
        return match (strtoupper(trim($code))) {
            'SAR' => 'ر.س',
            'YER' => 'ر.ي',
            'USD' => '$',
            default => strtoupper(trim($code)),
        };
    }
}
