<?php

namespace App\Http\Resources\Distributor;

use App\Models\SalesReturn;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SalesReturn
 */
class SalesReturnResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'client_uuid' => (string) $this->client_uuid,
            'return_number' => (string) $this->return_number,
            'offline_reference' => $this->offline_reference !== null ? (string) $this->offline_reference : null,
            'invoice_id' => (int) $this->invoice_id,
            'invoice_number' => $this->whenLoaded('invoice', fn (): ?string => $this->invoice?->invoice_number),
            'cycle_id' => (int) $this->cycle_id,
            'settlement_cycle_id' => (int) $this->cycle_id,
            'distributor_id' => (int) $this->distributor_id,
            'distributor_name' => $this->whenLoaded('distributor', fn (): ?string => $this->distributor?->name),
            'customer_id' => (int) $this->customer_id,
            'customer_name' => $this->whenLoaded('customer', fn (): ?string => $this->customer?->name),
            'settlement_type' => (string) $this->settlement_type,
            'currency_code' => strtoupper(trim((string) ($this->currency_code ?: 'SAR'))),
            'total_amount' => number_format((float) $this->total_amount, 2, '.', ''),
            'total_amount_base' => number_format((float) $this->total_amount_base, 2, '.', ''),
            'notes' => $this->notes,
            'returned_at' => $this->returned_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'created_at' => $this->created_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'items' => SalesReturnItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
