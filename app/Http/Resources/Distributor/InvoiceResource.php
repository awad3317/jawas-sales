<?php

namespace App\Http\Resources\Distributor;

use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Invoice
 */
class InvoiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $paymentStatus = match ($this->payment_type) {
            'cash' => 'paid',
            'partial' => 'partial',
            default => 'credit',
        };

        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'invoice_number' => $this->invoice_number,
            'distributor_id' => $this->distributor_id,
            'customer_id' => $this->customer_id,
            'customer_name' => $this->whenLoaded('customer', fn (): ?string => $this->customer?->name),
            'customer_region_id' => $this->whenLoaded('customer', fn (): ?int => $this->customer?->region_id),
            'customer_region' => $this->whenLoaded('customer', fn (): ?string => $this->customer?->relationLoaded('region') ? $this->customer->region?->name : null),
            'customer_address' => $this->whenLoaded('customer', fn (): ?string => $this->customer?->address),
            'customer_phone_local' => $this->whenLoaded('customer', fn (): ?string => Customer::formatLocalPhone($this->customer?->phone)),
            'customer_balance' => $this->whenLoaded('customer', fn (): ?string => $this->customer?->current_balance),
            'customer_balance_sar' => $this->whenLoaded('customer', fn (): ?string => $this->customer?->current_balance),
            'customer_balance_yer' => $this->whenLoaded('customer', fn (): ?string => $this->customer?->balance_yer),
            'distributor_name' => $this->whenLoaded('distributor', fn (): ?string => $this->distributor?->name),
            'settlement_cycle_id' => $this->settlement_cycle_id,
            'payment_type' => $this->payment_type,
            'payment_status' => $paymentStatus,
            'currency_code' => $this->currency_code,
            'payment_currency_code' => $this->payment_currency_code,
            'exchange_rate' => $this->exchange_rate,
            'exchange_rate_used' => $this->exchange_rate_used,
            'subtotal_base' => $this->subtotal_base,
            'subtotal' => $this->subtotal_base,
            'discount_total_base' => $this->discount_total_base,
            'discount_total' => $this->discount_total_base,
            'grand_total_original' => $this->grand_total_original,
            'grand_total_base' => $this->grand_total_base,
            'grand_total' => $this->grand_total_base,
            'paid_amount_original' => $this->paid_amount_original,
            'rounding_diff_yer' => $this->rounding_diff_yer ?? '0.00',
            'paid_amount_base' => $this->paid_amount_base,
            'paid_amount' => $this->paid_amount_base,
            'remaining_credit_base' => $this->remaining_credit_base,
            'remaining_amount' => $this->remaining_credit_base,
            'print_count' => (int) $this->print_count,
            'reprint_count' => (int) $this->reprint_count,
            'gps_lat' => $this->gps_lat,
            'gps_lng' => $this->gps_lng,
            'device_created_at' => $this->device_created_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'synced_at' => $this->synced_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'created_at' => $this->created_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'items' => InvoiceItemResource::collection($this->whenLoaded('items')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
        ];
    }
}
