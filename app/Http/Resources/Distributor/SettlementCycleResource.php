<?php

namespace App\Http\Resources\Distributor;

use App\Models\SettlementCycle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SettlementCycle
 */
class SettlementCycleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'distributor_id' => $this->distributor_id,
            'status' => $this->status,
            'opened_at' => $this->opened_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'closed_at' => $this->closed_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'expected_cash' => $this->expected_cash,
            'expected_cash_by_currency' => $this->getAttribute('expected_cash_by_currency') ?? [
                'YER' => 0.0,
                'SAR' => 0.0,
                'USD' => 0.0,
            ],
            'sales_by_currency' => $this->getAttribute('sales_by_currency') ?? [
                'SAR' => 0.0,
                'YER' => 0.0,
            ],
            'custodies_by_currency' => $this->getAttribute('custodies_by_currency') ?? [
                'SAR' => 0.0,
                'YER' => 0.0,
            ],
            'total_rounding_diff_yer' => round((float) ($this->getAttribute('total_rounding_diff_yer') ?? 0), 2),
            'received_cash' => $this->received_cash,
            'cash_variance' => $this->cash_variance,
            'notes' => $this->notes,
        ];
    }
}
