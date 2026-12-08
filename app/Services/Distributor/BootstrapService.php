<?php

namespace App\Services\Distributor;

use App\Http\Resources\Distributor\BootstrapResource;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\User;
use App\Models\VanStock;
use Carbon\CarbonInterface;

class BootstrapService
{
    /**
     * Build the complete initial offline-ready bootstrap payload for a distributor with zero N+1 queries.
     */
    public function buildBootstrapResource(User $distributor): BootstrapResource
    {
        $now = now('Asia/Aden');

        $distributor->loadMissing(['region:id,name']);

        $openCycle = SettlementCycle::query()
            ->select([
                'id',
                'distributor_id',
                'status',
                'opened_at',
                'closed_at',
                'expected_cash',
                'received_cash',
                'cash_variance',
                'notes',
            ])
            ->where('distributor_id', $distributor->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        $currencies = Currency::query()
            ->select([
                'code',
                'name_ar',
                'symbol',
                'is_base',
                'exchange_rate',
                'is_active',
                'updated_at',
            ])
            ->where('is_active', true)
            ->orderByDesc('is_base')
            ->orderBy('code')
            ->get();

        $latestRatesUpdatedAt = $currencies->max('updated_at');
        $ratesVersion = $latestRatesUpdatedAt instanceof CarbonInterface
            ? $latestRatesUpdatedAt->copy()->setTimezone('Asia/Aden')->toIso8601String()
            : ($latestRatesUpdatedAt !== null ? (string) $latestRatesUpdatedAt : null);

        $regions = Region::query()
            ->select(['id', 'name'])
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $categories = Category::query()
            ->select(['id', 'name', 'sort_order'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $products = Product::query()
            ->select([
                'id',
                'category_id',
                'sku',
                'name',
                'small_unit_name',
                'large_unit_name',
                'units_per_carton',
                'small_unit_price',
                'carton_price',
            ])
            ->where('is_active', true)
            ->with([
                'clearanceDiscounts' => function ($query) use ($distributor, $now): void {
                    $query->select([
                        'id',
                        'product_id',
                        'distributor_id',
                        'clearance_carton_price',
                        'max_base_units',
                        'used_base_units',
                        'starts_at',
                        'ends_at',
                    ])
                        ->where('is_active', true)
                        ->whereColumn('used_base_units', '<', 'max_base_units')
                        ->where('starts_at', '<=', $now)
                        ->where(function ($sub) use ($distributor): void {
                            $sub->whereNull('distributor_id')
                                ->orWhere('distributor_id', $distributor->id);
                        })
                        ->where(function ($sub) use ($now): void {
                            $sub->whereNull('ends_at')
                                ->orWhere('ends_at', '>=', $now);
                        })
                        ->orderBy('id');
                },
            ])
            ->orderBy('id')
            ->get();

        $vanStocks = VanStock::query()
            ->select([
                'id',
                'distributor_id',
                'product_id',
                'quantity_base_units',
                'updated_at',
            ])
            ->where('distributor_id', $distributor->id)
            ->with(['product:id,name,small_unit_name,large_unit_name,units_per_carton'])
            ->orderBy('product_id')
            ->get();

        $customers = Customer::query()
            ->select([
                'id',
                'client_uuid',
                'name',
                'phone',
                'region_id',
                'address',
                'current_balance',
                'credit_limit',
                'last_transaction_at',
            ])
            ->where('is_active', true)
            ->orderBy('name', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return new BootstrapResource([
            'server_time' => $now->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'rates_version' => $ratesVersion,
            'distributor' => $distributor,
            'settlement_cycle' => $openCycle,
            'currencies' => $currencies,
            'regions' => $regions,
            'categories' => $categories,
            'products' => $products,
            'van_stocks' => $vanStocks,
            'customers' => $customers,
        ]);
    }

    /**
     * Return the resolved offline-ready bootstrap payload as a plain associative array.
     *
     * @return array<string, mixed>
     */
    public function getPayload(User $distributor): array
    {
        $responseData = $this->buildBootstrapResource($distributor)
            ->toResponse(request())
            ->getData(true);

        return is_array($responseData['data'] ?? null) ? $responseData['data'] : $responseData;
    }
}
