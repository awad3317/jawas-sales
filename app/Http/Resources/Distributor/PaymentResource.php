<?php

namespace App\Http\Resources\Distributor;

use App\Models\Customer;
use App\Models\Payment;
use App\Services\CurrencyExchangeService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Payment
 */
class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'receipt_number' => $this->receipt_number,
            'offline_reference' => $this->offline_reference,
            'distributor_id' => $this->distributor_id,
            'customer_id' => $this->customer_id,
            'customer_name' => $this->whenLoaded('customer', fn (): ?string => $this->customer?->name),
            'customer_region_id' => $this->whenLoaded('customer', fn (): ?int => $this->customer?->region_id),
            'customer_region' => $this->whenLoaded('customer', fn (): ?string => $this->customer?->relationLoaded('region') ? $this->customer->region?->name : null),
            'customer_address' => $this->whenLoaded('customer', fn (): ?string => $this->customer?->address),
            'customer_phone_local' => $this->whenLoaded('customer', fn (): ?string => Customer::formatLocalPhone($this->customer?->phone)),
            'customer_balance' => $this->whenLoaded('customer', fn (): ?string => $this->customer?->current_balance),
            'distributor_name' => $this->whenLoaded(
                'distributor',
                fn (): ?string => $this->distributor?->name ?? ($this->distributor_id === null ? 'الإدارة (مباشر)' : null)
            ),
            'settlement_cycle_id' => $this->settlement_cycle_id,
            'customer_account_id' => $this->customer_account_id !== null ? (int) $this->customer_account_id : null,
            'account_currency_code' => $this->whenLoaded('customerAccount', fn (): ?string => $this->customerAccount?->currency_code),
            'invoice_id' => $this->invoice_id,
            'invoice_number' => $this->whenLoaded('invoice', fn (): ?string => $this->invoice?->invoice_number),
            'currency_code' => $this->currency_code,
            'paid_currency_code' => $this->paid_currency_code ?: $this->currency_code,
            'exchange_rate' => $this->exchange_rate,
            'exchange_rate_snapshot' => $this->exchange_rate,
            'paid_amount' => $this->paid_amount ?? $this->amount_original,
            'amount_original' => $this->amount_original,
            'amount' => $this->amount_original,
            'amount_base' => $this->amount_base,
            'base_amount' => $this->amount_base,
            'account_amount' => $this->account_amount ?? $this->amount_base,
            'receipt_summary' => app(CurrencyExchangeService::class)->formatReceiptNote($this->resource),
            'note' => $this->note,
            'notes' => $this->note,
            'print_count' => (int) $this->print_count,
            'device_created_at' => $this->device_created_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'synced_at' => $this->synced_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'created_at' => $this->created_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
        ];
    }
}
