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
            default => 'تسوية رصيد',
        };

        return [
            'id' => $this->id,
            'entry_type' => $this->entry_type,
            'type_label' => $arabicLabel,
            'reference_id' => (int) $this->reference_id,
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
        ];
    }
}
