<?php

namespace App\Http\Resources\Admin;

use App\Models\Currency;
use App\Support\CurrencyMath;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Currency
 */
class AdminCurrencyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $rateMode = $this->resolvedRateMode();
        $rateFloat = round((float) $this->exchange_rate, 4);

        return [
            'id' => (string) $this->code,
            'code' => (string) $this->code,
            'name_ar' => (string) $this->name_ar,
            'name' => (string) $this->name_ar,
            'symbol' => (string) $this->symbol,
            'is_base' => (bool) $this->is_base,
            'rate_mode' => $rateMode,
            'rate_relation' => CurrencyMath::formatRateRelation((string) $this->code, $rateFloat, $rateMode),
            'exchange_rate' => number_format($rateFloat, 4, '.', ''),
            'exchange_rate_num' => $rateFloat,
            'exchange_rate_display' => CurrencyMath::formatRate($rateFloat),
            'is_active' => (bool) $this->is_active,
            'updated_by_name' => $this->whenLoaded('updatedByUser', fn (): ?string => $this->updatedByUser?->name),
            'updated_at' => $this->updated_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
        ];
    }
}
