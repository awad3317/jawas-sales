<?php

namespace App\Http\Resources\Admin;

use App\Models\Customer;
use App\Models\CustomerAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Customer
 */
class AdminCustomerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $balance = round((float) $this->current_balance, 2);
        $balanceStatus = $balance > 0.009
            ? 'debt'
            : ($balance < -0.009 ? 'credit' : 'settled');

        return [
            'id' => (int) $this->id,
            'client_uuid' => (string) $this->client_uuid,
            'name' => (string) $this->name,
            'phone' => $this->phone,
            'phone_local' => Customer::formatLocalPhone($this->phone),
            'region_id' => $this->region_id !== null ? (int) $this->region_id : null,
            'region_name' => $this->whenLoaded('region', fn (): ?string => $this->region?->name),
            'address' => $this->address,
            'current_balance' => number_format($balance, 2, '.', ''),
            'balance_status' => $balanceStatus,
            'is_active' => (bool) $this->is_active,
            'invoices_count' => (int) ($this->invoices_count ?? 0),
            'payments_count' => (int) ($this->payments_count ?? 0),
            'last_activity_at' => $this->last_transaction_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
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
