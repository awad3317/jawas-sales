<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'sku',
        'major_unit_name',
        'name',
        'small_unit_name',
        'large_unit_name',
        'units_per_carton',
        'is_carton_only',
        'small_unit_price',
        'carton_price',
        'currency_code',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'units_per_carton' => 'integer',
            'is_carton_only' => 'boolean',
            'small_unit_price' => 'decimal:2',
            'carton_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Determine whether this product is sold by full carton only (no small-unit entry).
     */
    public function isCartonOnly(): bool
    {
        return (bool) $this->is_carton_only || (int) $this->units_per_carton === 1;
    }

    /**
     * Determine whether pack conversion (units_per_carton) is locked by active stock or history.
     */
    public function hasInventoryOrHistory(): bool
    {
        if (! $this->exists) {
            return false;
        }

        return isset(static::lockedProductIds([(int) $this->id])[(int) $this->id]);
    }

    /**
     * Precompute locked product IDs in bulk (constant queries, zero N+1).
     *
     * @param  array<int, int|string>  $productIds
     * @return array<int, bool>
     */
    public static function lockedProductIds(array $productIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $productIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $locked = [];
        $markLocked = static function (iterable $foundIds) use (&$locked): void {
            foreach ($foundIds as $foundId) {
                $id = (int) $foundId;
                if ($id > 0) {
                    $locked[$id] = true;
                }
            }
        };

        $markLocked(VanStock::query()->whereIn('product_id', $ids)->where('quantity_base_units', '>', 0)->distinct()->pluck('product_id'));
        $markLocked(StockMovement::query()->whereIn('product_id', $ids)->distinct()->pluck('product_id'));
        $markLocked(CustodyItem::query()->whereIn('product_id', $ids)->distinct()->pluck('product_id'));
        $markLocked(InvoiceItem::query()->whereIn('product_id', $ids)->distinct()->pluck('product_id'));

        $unappliedCarryOvers = SettlementCycle::query()
            ->where('status', 'closed')
            ->where('remaining_stock_action', 'carry_over')
            ->whereNull('carried_over_to_cycle_id')
            ->whereNotNull('remaining_stock_snapshot')
            ->get(['id', 'remaining_stock_snapshot']);

        $lookup = array_flip($ids);
        foreach ($unappliedCarryOvers as $cycle) {
            foreach ((array) $cycle->remaining_stock_snapshot as $item) {
                $itemProductId = (int) ($item['product_id'] ?? 0);
                $qty = (int) ($item['quantity_base_units'] ?? $item['total_small_units'] ?? 0);
                if ($itemProductId > 0 && $qty > 0 && isset($lookup[$itemProductId])) {
                    $locked[$itemProductId] = true;
                }
            }
        }

        return $locked;
    }

    /**
     * Split base units into cartons and small units (packets).
     *
     * @return array{cartons: int, packets: int}
     */
    public function splitBaseUnits(int $baseUnits): array
    {
        $unitsPerCarton = max(1, (int) $this->units_per_carton);

        return [
            'cartons' => intdiv($baseUnits, $unitsPerCarton),
            'packets' => $baseUnits % $unitsPerCarton,
        ];
    }

    /**
     * Convert cartons and packets into total base units.
     */
    public function toBaseUnits(int $cartons, int $packets = 0): int
    {
        return ($cartons * max(1, (int) $this->units_per_carton)) + $packets;
    }

    /**
     * Resolve the major packaging unit label (defaulting to كرتون).
     */
    public function majorUnitName(): string
    {
        $raw = trim((string) ($this->major_unit_name ?: $this->large_unit_name ?: ''));

        return $raw !== '' ? $raw : 'كرتون';
    }

    /**
     * Format base units into a human-readable Arabic stock string (e.g., "8 كرتون و 9 باكت").
     */
    public function formatStock(int $baseUnits): string
    {
        $largeUnit = $this->majorUnitName();
        $smallUnit = $this->small_unit_name ?: 'باكت';

        if ($baseUnits <= 0) {
            return "0 {$largeUnit}";
        }

        $parts = $this->splitBaseUnits($baseUnits);
        $cartons = $parts['cartons'];
        $packets = $parts['packets'];

        if ($cartons > 0 && $packets > 0) {
            return "{$cartons} {$largeUnit} و {$packets} {$smallUnit}";
        }

        if ($cartons > 0) {
            return "{$cartons} {$largeUnit}";
        }

        return "{$packets} {$smallUnit}";
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    public function clearanceDiscounts(): HasMany
    {
        return $this->hasMany(ClearanceDiscount::class);
    }

    public function distributorClearances(): HasMany
    {
        return $this->hasMany(DistributorProductClearance::class);
    }

    public function custodyItems(): HasMany
    {
        return $this->hasMany(CustodyItem::class);
    }

    public function vanStocks(): HasMany
    {
        return $this->hasMany(VanStock::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
}
