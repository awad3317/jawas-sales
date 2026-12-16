<?php

namespace App\Http\Resources\Distributor;

use App\Models\Custody;
use App\Models\VanStock;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Custody
 */
class CustodyResource extends JsonResource
{
    /**
     * @var Collection<int, VanStock>|null
     */
    protected ?Collection $vanStocks = null;

    /**
     * Attach updated van stocks summary to this custody response.
     *
     * @param  Collection<int, VanStock>  $vanStocks
     */
    public function withVanStocks(Collection $vanStocks): static
    {
        $this->vanStocks = $vanStocks;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $hasPhoto = is_string($this->paper_photo_path) && trim($this->paper_photo_path) !== '';

        $data = [
            'id' => $this->id,
            'client_uuid' => $this->client_uuid,
            'distributor_id' => $this->distributor_id,
            'settlement_cycle_id' => $this->settlement_cycle_id,
            'currency_code' => (string) ($this->currency_code ?: 'SAR'),
            'paper_invoice_number' => $this->paper_invoice_number,
            'paper_invoice_total' => $this->paper_invoice_total,
            'calculated_total' => $this->calculated_total,
            'variance_amount' => number_format(
                (float) $this->calculated_total - (float) $this->paper_invoice_total,
                2,
                '.',
                ''
            ),
            'is_matched' => (bool) $this->is_matched,
            'paper_photo_path' => $this->paper_photo_path,
            'has_photo' => $hasPhoto,
            'photo_url' => $hasPhoto
                ? route('api.v1.distributor.custodies.photo', ['custody' => $this->id], false)
                : null,
            'is_locked' => (bool) $this->is_locked,
            'device_created_at' => $this->device_created_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'synced_at' => $this->synced_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'created_at' => $this->created_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'items' => CustodyItemResource::collection($this->whenLoaded('items')),
        ];

        if ($this->vanStocks !== null) {
            $data['van_stocks'] = VanStockResource::collection($this->vanStocks);
        }

        return $data;
    }
}
