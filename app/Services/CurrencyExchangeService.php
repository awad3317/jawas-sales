<?php

namespace App\Services;

use App\Exceptions\DomainValidationException;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\Payment;

class CurrencyExchangeService
{
    /**
     * Resolve the system base currency code from the currencies table.
     */
    public function baseCurrencyCode(): string
    {
        $base = Currency::query()
            ->where('is_base', true)
            ->value('code');

        return $base !== null && trim((string) $base) !== ''
            ? strtoupper(trim((string) $base))
            : 'YER';
    }

    /**
     * Return the active conversion multiplier from $fromCurrency into $toCurrency.
     * For example, given SAR=530 and YER=1: getRate('SAR', 'YER') = 530.0, getRate('YER', 'SAR') = 1/530.
     */
    public function getRate(string $fromCurrency, string $toCurrency): float
    {
        $from = strtoupper(trim($fromCurrency));
        $to = strtoupper(trim($toCurrency));

        $currencies = Currency::query()
            ->whereIn('code', array_values(array_unique([$from, $to])))
            ->get(['code', 'is_base', 'exchange_rate', 'is_active'])
            ->keyBy(static fn (Currency $c): string => strtoupper(trim((string) $c->code)));

        $fromRow = $currencies->get($from);
        if ($fromRow === null || ! (bool) $fromRow->is_active || (float) $fromRow->exchange_rate <= 0.0) {
            throw DomainValidationException::withMessage('currency_code', "العملة ({$from}) غير مفعّلة أو غير موجودة.");
        }

        if ($from === $to) {
            return 1.0;
        }

        $toRow = $currencies->get($to);
        if ($toRow === null || ! (bool) $toRow->is_active || (float) $toRow->exchange_rate <= 0.0) {
            throw DomainValidationException::withMessage('currency_code', "العملة ({$to}) غير مفعّلة أو غير موجودة.");
        }

        return (float) $fromRow->exchange_rate / (float) $toRow->exchange_rate;
    }

    /**
     * Return an active currency's value in base YER units (SAR=530, USD=2000, YER=1).
     */
    public function getBaseRate(string $currencyCode): float
    {
        $code = strtoupper(trim($currencyCode));

        /** @var Currency|null $row */
        $row = Currency::query()
            ->where('code', $code)
            ->first(['code', 'is_base', 'exchange_rate', 'is_active']);

        if ($row === null || ! (bool) $row->is_active || (float) $row->exchange_rate <= 0.0) {
            throw DomainValidationException::withMessage('currency_code', "العملة ({$code}) غير مفعّلة أو غير موجودة.");
        }

        return (float) $row->exchange_rate;
    }

    /**
     * Return a human-readable positive FX rate snapshot (>= 1 when converting against YER/between pairs).
     */
    public function resolveStoredExchangeRate(string $paidCurrency, string $accountCurrency): float
    {
        $from = strtoupper(trim($paidCurrency));
        $to = strtoupper(trim($accountCurrency));

        if ($from === $to) {
            return 1.0;
        }

        $direct = $this->getRate($from, $to);

        return $direct >= 1.0 ? $direct : (1.0 / $direct);
    }

    /**
     * Convert an amount from $fromCurrency to $toCurrency rounded to 2 decimal places.
     */
    public function convert(float $amount, string $fromCurrency, string $toCurrency, ?float $overrideRate = null): float
    {
        $from = strtoupper(trim($fromCurrency));
        $to = strtoupper(trim($toCurrency));

        if ($from === $to) {
            return round($amount, 2);
        }

        if ($overrideRate !== null) {
            if ($overrideRate <= 0.0) {
                throw DomainValidationException::withMessage('exchange_rate', 'سعر الصرف يجب أن يكون أكبر من صفر.');
            }

            return round($amount * $overrideRate, 2);
        }

        $rate = $this->getRate($from, $to);

        return round($amount * $rate, 2);
    }

    /**
     * Apply Yemeni 100-riyal half-down rounding on full YER cash settlement of a non-YER balance.
     * Examples: 51,940 -> 51,900; 51,950 -> 51,900; 51,951 -> 52,000.
     */
    public function roundYerCashHalfDown(float $exactYerAmount): float
    {
        if ($exactYerAmount <= 0.0) {
            return 0.0;
        }

        return (float) (floor(($exactYerAmount + 49.9999) / 100) * 100);
    }

    /**
     * Generate a crisp Arabic receipt summary for multi-currency or single-currency payments (zero DB queries).
     */
    public function formatReceiptNote(Payment $payment): string
    {
        $paidCurrency = strtoupper(trim((string) ($payment->paid_currency_code ?: $payment->currency_code ?: 'SAR')));
        $accountCurrency = $payment->relationLoaded('customerAccount') && $payment->customerAccount !== null
            ? strtoupper(trim((string) $payment->customerAccount->currency_code))
            : null;

        $paidAmount = round((float) ($payment->paid_amount ?? $payment->amount_original ?? 0.0), 2);
        $accountAmount = round((float) ($payment->account_amount ?? $payment->amount_base ?? $payment->amount_original ?? 0.0), 2);
        $paidSymbol = $this->currencySymbol($paidCurrency);

        if ($accountCurrency === null || $paidCurrency === $accountCurrency) {
            $suffix = $accountCurrency !== null ? " وقيده في حساب {$accountCurrency}" : '';

            return 'تم استلام '.number_format($paidAmount, 2)." {$paidSymbol}{$suffix}";
        }

        $accountSymbol = $this->currencySymbol($accountCurrency);
        $rateFormatted = number_format((float) $payment->exchange_rate, 2);

        return 'تم استلام '.number_format($paidAmount, 2)." {$paidSymbol}"
            .' وتقييدها بمبلغ '.number_format($accountAmount, 2)." {$accountSymbol}"
            ." في حساب {$accountCurrency} (بسعر صرف {$rateFormatted})";
    }

    /**
     * Filter out zero balances and sort a keyed currency map in canonical display order (SAR, YER, USD, ...).
     *
     * @param  array<string, float|int|string>  $totals
     * @return array<string, float>
     */
    public static function normalizeCurrencyTotals(array $totals, bool $keepNegative = false): array
    {
        $clean = [];
        foreach ($totals as $rawCode => $rawVal) {
            $code = strtoupper(trim((string) $rawCode));
            if ($code === '') {
                continue;
            }

            $val = round((float) $rawVal, 2);
            if ($keepNegative ? abs($val) < 0.01 : $val < 0.01) {
                continue;
            }

            $clean[$code] = round(($clean[$code] ?? 0.0) + $val, 2);
        }

        $order = ['SAR' => 0, 'YER' => 1, 'USD' => 2];
        uksort($clean, static function (string $a, string $b) use ($order): int {
            $ia = $order[$a] ?? 99;
            $ib = $order[$b] ?? 99;
            if ($ia !== $ib) {
                return $ia <=> $ib;
            }

            return strcmp($a, $b);
        });

        return $clean;
    }

    /**
     * Merge multiple keyed currency maps cleanly without currency conversion.
     *
     * @param  array<string, float|int|string>  ...$maps
     * @return array<string, float>
     */
    public static function mergeCurrencyTotals(array ...$maps): array
    {
        $combined = [];
        foreach ($maps as $map) {
            foreach ($map as $rawCode => $rawVal) {
                $code = strtoupper(trim((string) $rawCode));
                if ($code === '') {
                    continue;
                }
                $combined[$code] = round(($combined[$code] ?? 0.0) + (float) $rawVal, 2);
            }
        }

        return self::normalizeCurrencyTotals($combined);
    }

    /**
     * Sort integer transaction counts per currency in canonical display order, omitting zeros.
     *
     * @param  array<string, int|float|string>  $counts
     * @return array<string, int>
     */
    public static function sortCurrencyCounts(array $counts): array
    {
        $clean = [];
        foreach ($counts as $rawCode => $rawVal) {
            $code = strtoupper(trim((string) $rawCode));
            $cnt = (int) $rawVal;
            if ($code === '' || $cnt <= 0) {
                continue;
            }
            $clean[$code] = ($clean[$code] ?? 0) + $cnt;
        }

        $order = ['SAR' => 0, 'YER' => 1, 'USD' => 2];
        uksort($clean, static function (string $a, string $b) use ($order): int {
            $ia = $order[$a] ?? 99;
            $ib = $order[$b] ?? 99;
            if ($ia !== $ib) {
                return $ia <=> $ib;
            }

            return strcmp($a, $b);
        });

        return $clean;
    }

    /**
     * Return Arabic display symbol for standard currencies without querying DB.
     */
    public function currencySymbol(string $currencyCode): string
    {
        return match (strtoupper(trim($currencyCode))) {
            'SAR' => 'ر.س',
            'YER' => 'ر.ي',
            'USD' => '$',
            default => strtoupper(trim($currencyCode)),
        };
    }

    /**
     * Recompute and persist a customer's aggregate YER-equivalent current_balance from all currency accounts.
     */
    public function syncCustomerTotalBaseBalance(Customer $lockedCustomer): string
    {
        $rates = Currency::query()
            ->pluck('exchange_rate', 'code')
            ->all();

        $accounts = CustomerAccount::query()
            ->where('customer_id', $lockedCustomer->id)
            ->get(['currency_code', 'current_balance']);

        $totalYer = 0.0;
        foreach ($accounts as $account) {
            $code = strtoupper(trim((string) $account->currency_code));
            $rate = (float) ($rates[$code] ?? 1.0);
            $totalYer = round($totalYer + ((float) $account->current_balance * $rate), 2);
        }

        $formatted = number_format($totalYer, 2, '.', '');
        $lockedCustomer->current_balance = $formatted;

        return $formatted;
    }

    /**
     * Backfill a legacy/manual YER customer balance delta into the customer's YER account
     * when all customer_accounts rows are still 0.00 while customers.current_balance is non-zero.
     */
    public function syncLegacyZeroedYerAccountIfNeeded(Customer $lockedCustomer): void
    {
        $customerBalance = round((float) $lockedCustomer->current_balance, 2);
        if (abs($customerBalance) <= 0.009) {
            return;
        }

        $hasNonZeroAccount = CustomerAccount::query()
            ->where('customer_id', $lockedCustomer->id)
            ->where('current_balance', '!=', '0.00')
            ->exists();

        if ($hasNonZeroAccount) {
            return;
        }

        $yerAccount = CustomerAccount::query()
            ->where('customer_id', $lockedCustomer->id)
            ->where('currency_code', 'YER')
            ->lockForUpdate()
            ->first();

        if ($yerAccount !== null) {
            $yerAccount->update([
                'current_balance' => number_format($customerBalance, 2, '.', ''),
            ]);
        }
    }
}
