<?php

namespace App\Http\Resources\Distributor;

use App\Models\Currency;
use App\Support\CurrencyMath;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Currency
 */
class CurrencyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $rateMode = $this->resolvedRateMode();

        return [
            'code' => $this->code,
            'name_ar' => $this->name_ar,
            'symbol' => $this->symbol,
            'is_base' => (bool) $this->is_base,
            'rate_mode' => $rateMode,
            'rate_relation' => CurrencyMath::formatRateRelation((string) $this->code, (float) $this->exchange_rate, $rateMode),
            'exchange_rate' => $this->exchange_rate,
            'exchange_rate_display' => CurrencyMath::formatRate((float) $this->exchange_rate),
            'updated_at' => $this->updated_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
        ];
    }
}
