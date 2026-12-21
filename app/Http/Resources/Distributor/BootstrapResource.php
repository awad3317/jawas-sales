<?php

namespace App\Http\Resources\Distributor;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BootstrapResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'server_time' => $this->resource['server_time'],
            'rates_version' => $this->resource['rates_version'],
            'document_sequences' => $this->resource['document_sequences'] ?? null,
            'distributor' => new DistributorProfileResource($this->resource['distributor']),
            'settlement_cycle' => $this->resource['settlement_cycle'] !== null
                ? new SettlementCycleResource($this->resource['settlement_cycle'])
                : null,
            'currencies' => CurrencyResource::collection($this->resource['currencies']),
            'regions' => RegionResource::collection($this->resource['regions']),
            'categories' => CategoryResource::collection($this->resource['categories']),
            'products' => ProductResource::collection($this->resource['products']),
            'van_stocks' => VanStockResource::collection($this->resource['van_stocks']),
            'customers' => CustomerResource::collection($this->resource['customers']),
            'sales_returns' => $this->resource['sales_returns'] ?? [],
        ];
    }
}
