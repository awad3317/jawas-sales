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

        $grandTotalOriginal = round((float) $this->grand_total_original, 2);
        $paidAmountOriginal = round((float) $this->paid_amount_original, 2);
        $remainingAmountOriginal = round(max(0.0, $grandTotalOriginal - $paidAmountOriginal), 2);

        return [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'checkout_group_uuid' => $this->checkout_group_uuid,
            'is_split' => $this->checkout_group_uuid !== null,
            'invoice_number' => $this->invoice_number,
            'offline_reference' => $this->offline_reference,
            'distributor_id' => $this->distributor_id,
            'customer_id' => $this->customer_id,
            'customer_account_id' => $this->customer_account_id !== null ? (int) $this->customer_account_id : null,
            'account_currency_code' => $this->whenLoaded('customerAccount', fn (): ?string => $this->customerAccount?->currency_code),
            'customer_name' => $this->whenLoaded('customer', fn (): ?string => $this->customer?->name),
            'customer_region_id' => $this->whenLoaded('customer', fn (): ?int => $this->customer?->region_id),
            'customer_region' => $this->whenLoaded('customer', fn (): ?string => $this->customer?->relationLoaded('region') ? $this->customer->region?->name : null),
            'customer_address' => $this->whenLoaded('customer', fn (): ?string => $this->customer?->address),
            'customer_phone_local' => $this->whenLoaded('customer', fn (): ?string => Customer::formatLocalPhone($this->customer?->phone)),
            'customer_balance' => $this->whenLoaded('customer', fn (): ?string => $this->customer?->current_balance),
            'distributor_name' => $this->whenLoaded('distributor', fn (): ?string => $this->distributor?->name),
            'settlement_cycle_id' => $this->settlement_cycle_id,
            'payment_type' => $this->payment_type,
            'payment_status' => $paymentStatus,
            'currency_code' => $this->currency_code,
            'exchange_rate' => $this->exchange_rate,
            'subtotal_base' => $this->subtotal_base,
            'subtotal' => $this->subtotal_base,
            'discount_total_base' => $this->discount_total_base,
            'discount_total' => $this->discount_total_base,
            'grand_total_original' => $this->grand_total_original,
            'grand_total_base' => $this->grand_total_base,
            'grand_total' => $this->grand_total_base,
            'paid_amount_original' => $this->paid_amount_original,
            'paid_amount_base' => $this->paid_amount_base,
            'paid_amount' => $this->paid_amount_base,
            'remaining_credit_base' => $this->remaining_credit_base,
            'remaining_amount_original' => number_format($remainingAmountOriginal, 2, '.', ''),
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
