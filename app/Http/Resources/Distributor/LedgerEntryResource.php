<?php

namespace App\Http\Resources\Distributor;

use App\Models\CustomerLedgerEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CustomerLedgerEntry
 */
class LedgerEntryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $arabicLabel = match ($this->entry_type) {
            'invoice' => 'فاتورة بيع',
            'payment' => 'سند قبض',
            'return' => 'مرتجع مبيعات',
            'opening_balance' => 'رصيد افتتاحي',
            default => 'تسوية رصيد',
        };
        $isPrintable = in_array($this->entry_type, ['invoice', 'payment'], true);

        return [
            'id' => $this->id,
            'customer_account_id' => $this->customer_account_id !== null ? (int) $this->customer_account_id : null,
            'entry_type' => $this->entry_type,
            'reference_type' => $this->entry_type,
            'type_label' => $arabicLabel,
            'is_printable' => $isPrintable,
            'has_receipt' => $isPrintable,
            'reference_id' => $this->reference_id !== null ? (int) $this->reference_id : null,
            'reference_number' => $this->getAttribute('resolved_reference_number'),
            'currency_code' => $this->currency_code,
            'exchange_rate' => $this->exchange_rate,
            'amount_original' => $this->amount_original,
            'debit' => $this->debit,
            'credit' => $this->credit,
            'running_balance' => $this->balance_after,
            'balance_after' => $this->balance_after,
            'note' => $this->note,
            'device_created_at' => $this->device_created_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'created_at' => $this->created_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'invoice' => $this->whenLoaded('invoice', fn (): mixed => $this->invoice !== null ? new InvoiceResource($this->invoice) : null),
            'payment' => $this->whenLoaded('payment', fn (): mixed => $this->payment !== null ? new PaymentResource($this->payment) : null),
            'sales_return' => $this->whenLoaded('salesReturn', fn (): mixed => $this->salesReturn !== null ? new SalesReturnResource($this->salesReturn) : null),
        ];
    }
}
