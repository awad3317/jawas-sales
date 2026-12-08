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
            'received_cash' => $this->received_cash,
            'cash_variance' => $this->cash_variance,
            'notes' => $this->notes,
        ];
    }
}
