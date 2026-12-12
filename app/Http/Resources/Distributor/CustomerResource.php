<?php

namespace App\Http\Resources\Distributor;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Customer
 */
class CustomerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $balanceSar = round((float) $this->current_balance, 2);
        $balanceYer = round((float) ($this->balance_yer ?? 0), 2);
        $balanceYerStatus = $balanceYer > 0.009
            ? 'debt'
            : ($balanceYer < -0.009 ? 'credit' : 'settled');

        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'name' => $this->name,
            'phone' => $this->phone,
            'phone_local' => Customer::formatLocalPhone($this->phone),
            'region_id' => $this->region_id,
            'region_name' => $this->whenLoaded('region', fn (): ?string => $this->region?->name),
            'address' => $this->address,
            'current_balance' => $this->current_balance,
            'balance_sar' => number_format($balanceSar, 2, '.', ''),
            'balance_yer' => number_format($balanceYer, 2, '.', ''),
            'balance_yer_status' => $balanceYerStatus,
            'credit_limit' => $this->credit_limit,
            'last_transaction_at' => $this->last_transaction_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'total_debit' => $this->when(
                $this->getAttribute('ledger_total_debit') !== null,
                fn (): float => (float) $this->getAttribute('ledger_total_debit')
            ),
            'total_credit' => $this->when(
                $this->getAttribute('ledger_total_credit') !== null,
                fn (): float => (float) $this->getAttribute('ledger_total_credit')
            ),
            'recent_ledger_entries' => LedgerEntryResource::collection($this->whenLoaded('ledgerEntries')),
        ];
    }
}
