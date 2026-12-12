<?php

namespace App\Services\Admin;

use App\Exceptions\DomainValidationException;
use App\Models\AuditLog;
use App\Models\Currency;
use App\Models\CurrencyRateHistory;
use App\Models\ExchangeRateLog;
use App\Models\User;
use App\Support\CurrencyMath;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdminCurrencyService
{
    /**
     * List all currencies ordered with base currency (YER) first then code ascending.
     *
     * @return Collection<int, Currency>
     */
    public function listCurrencies(): Collection
    {
        return Currency::query()
            ->with('updatedByUser:id,name')
            ->orderByDesc('is_base')
            ->orderBy('code')
            ->get();
    }

    /**
     * Update a currency's exchange rate / active state while strictly protecting base YER.
     *
     * @param  array{exchange_rate: float|int|string, is_active?: mixed, device_created_at?: ?string}  $data
     */
    public function update(User $admin, Currency $currency, array $data): Currency
    {
        return DB::transaction(function () use ($admin, $currency, $data): Currency {
            /** @var Currency $locked */
            $locked = Currency::query()
                ->where('code', $currency->code)
                ->lockForUpdate()
                ->firstOrFail();

            $newRate = round((float) $data['exchange_rate'], 4);
            if ($newRate <= 0.0) {
                throw DomainValidationException::withMessage('exchange_rate', 'سعر الصرف يجب أن يكون أكبر من صفر.');
            }

            $isBase = (bool) $locked->is_base || strtoupper((string) $locked->code) === CurrencyMath::BASE_CURRENCY;
            if ($isBase) {
                if (abs($newRate - 1.0) > 0.0001) {
                    throw DomainValidationException::withMessage(
                        'exchange_rate',
                        'لا يمكن تغيير سعر صرف العملة الأساسية (SAR) عن 1.00.'
                    );
                }

                if (array_key_exists('is_active', $data) && $data['is_active'] !== null && ! filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN)) {
                    throw DomainValidationException::withMessage(
                        'is_active',
                        'لا يمكن تعطيل العملة الأساسية (SAR).'
                    );
                }
            }

            $oldRate = round((float) $locked->exchange_rate, 4);
            $oldActive = (bool) $locked->is_active;
            $newActive = array_key_exists('is_active', $data) && $data['is_active'] !== null
                ? filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN)
                : $oldActive;

            $now = now('Asia/Aden');
            $deviceCreatedAt = $this->parseTimestamp($data['device_created_at'] ?? null);
            $rateMode = CurrencyMath::rateModeFor(
                (string) $locked->code,
                $locked->rate_mode ? (string) $locked->rate_mode : null,
                $isBase,
            );

            // Preserve prior active rate window before recording a change if no history existed yet
            if (
                abs($newRate - $oldRate) > 0.0001
                && CurrencyRateHistory::query()->where('currency_code', $locked->code)->doesntExist()
            ) {
                CurrencyRateHistory::query()->create([
                    'currency_code' => $locked->code,
                    'rate' => number_format($oldRate, 4, '.', ''),
                    'rate_mode' => $rateMode,
                    'effective_from' => $locked->updated_at ?? $now->copy()->subDays(30),
                    'effective_to' => $now,
                    'created_by' => $locked->updated_by ?? $admin->id,
                ]);
            }

            $locked->update([
                'exchange_rate' => number_format($newRate, 4, '.', ''),
                'rate_mode' => $rateMode,
                'is_active' => $isBase ? true : $newActive,
                'updated_by' => $admin->id,
                'updated_at' => $now,
            ]);

            if (abs($newRate - $oldRate) > 0.0001) {
                ExchangeRateLog::query()->create([
                    'currency_code' => $locked->code,
                    'old_rate' => number_format($oldRate, 4, '.', ''),
                    'new_rate' => number_format($newRate, 4, '.', ''),
                    'changed_by' => $admin->id,
                    'created_at' => $now,
                ]);

                CurrencyRateHistory::recordRateChange($locked->fresh() ?? $locked, $admin->id, $now);
            }

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'currency_updated',
                'entity_type' => 'Currency',
                'entity_id' => null,
                'old_values' => [
                    'code' => $locked->code,
                    'exchange_rate' => $oldRate,
                    'rate_mode' => $rateMode,
                    'is_active' => $oldActive,
                ],
                'new_values' => [
                    'code' => $locked->code,
                    'exchange_rate' => $newRate,
                    'rate_mode' => $rateMode,
                    'is_active' => (bool) $locked->is_active,
                    'summary' => "تحديث سعر صرف {$locked->name_ar} ({$locked->code}): "
                        .CurrencyMath::formatRate($oldRate).' ← '.CurrencyMath::formatRate($newRate)
                        .' ('.CurrencyMath::formatRateRelation((string) $locked->code, $newRate, $rateMode).')',
                ],
                'is_red_flag' => false,
                'device_created_at' => $deviceCreatedAt,
                'created_at' => $now,
            ]);

            return $locked->load('updatedByUser:id,name');
        });
    }

    private function parseTimestamp(mixed $value): Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return now('Asia/Aden');
        }

        $trimmed = trim($value);
        $hasTz = (bool) preg_match('/(Z|[+-]\d{2}:?\d{2})$/i', $trimmed);

        return $hasTz
            ? Carbon::parse($trimmed)->setTimezone('Asia/Aden')
            : Carbon::parse($trimmed, 'Asia/Aden');
    }
}
