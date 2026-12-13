<?php

namespace App\Http\Resources\Distributor;

use App\Models\Customer;
use App\Models\CustomerAccount;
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
            'accounts' => $this->whenLoaded('accounts', fn (): array => $this->accounts->map(static fn (CustomerAccount $acc): array => [
                'id' => (int) $acc->id,
                'currency_code' => (string) $acc->currency_code,
                'opening_balance' => number_format((float) $acc->opening_balance, 2, '.', ''),
                'current_balance' => number_format((float) $acc->current_balance, 2, '.', ''),
                'is_active' => (bool) $acc->is_active,
            ])->values()->all()),
        ];
    }
}
