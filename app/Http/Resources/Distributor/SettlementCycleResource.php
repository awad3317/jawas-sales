<?php

namespace App\Http\Resources\Distributor;

use App\Models\CycleCashBox;
use App\Models\SettlementCycle;
use App\Services\CurrencyExchangeService;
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
        $expectedCashByCurrency = $this->relationLoaded('cashBoxes')
            ? CurrencyExchangeService::normalizeCurrencyTotals(
                $this->cashBoxes
                    ->mapWithKeys(static fn (CycleCashBox $box): array => [
                        (string) $box->currency_code => (float) $box->expected_amount,
                    ])
                    ->all(),
                true
            )
            : [];

        $payload = [
            'id' => $this->id,
            'distributor_id' => $this->distributor_id,
            'status' => $this->status,
            'opened_at' => $this->opened_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'closed_at' => $this->closed_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'expected_cash' => $this->expected_cash,
            'received_cash' => $this->received_cash,
            'cash_variance' => $this->cash_variance,
            'notes' => $this->notes,
            'expected_cash_by_currency' => $expectedCashByCurrency,
            'cash_boxes' => $this->whenLoaded('cashBoxes', fn (): array => $this->cashBoxes->map(static fn (CycleCashBox $box): array => [
                'id' => (int) $box->id,
                'currency_code' => (string) $box->currency_code,
                'expected_amount' => number_format((float) $box->expected_amount, 2, '.', ''),
                'delivered_amount' => number_format((float) $box->delivered_amount, 2, '.', ''),
            ])->values()->all()),
        ];

        $returnsSummary = $this->resource->getAttribute('returns_summary');
        if (is_array($returnsSummary)) {
            $payload['returns_summary'] = $returnsSummary;
        }

        return $payload;
    }
}
