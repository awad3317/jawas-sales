<?php

namespace App\Http\Resources\Admin;

use App\Models\Currency;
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
        return [
            'id' => (string) $this->code,
            'code' => (string) $this->code,
            'name_ar' => (string) $this->name_ar,
            'name' => (string) $this->name_ar,
            'symbol' => (string) $this->symbol,
            'is_base' => (bool) $this->is_base,
            'exchange_rate' => number_format((float) $this->exchange_rate, 4, '.', ''),
            'exchange_rate_num' => round((float) $this->exchange_rate, 4),
            'is_active' => (bool) $this->is_active,
            'updated_by_name' => $this->whenLoaded('updatedByUser', fn (): ?string => $this->updatedByUser?->name),
            'updated_at' => $this->updated_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
        ];
    }
}
