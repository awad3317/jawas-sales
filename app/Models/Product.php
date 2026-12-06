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
        'name',
        'small_unit_name',
        'large_unit_name',
        'units_per_carton',
        'small_unit_price',
        'carton_price',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'units_per_carton' => 'integer',
            'small_unit_price' => 'decimal:2',
            'carton_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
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
     * Format base units into a human-readable Arabic stock string (e.g., "8 كرتون و 9 باكت").
     */
    public function formatStock(int $baseUnits): string
    {
        $largeUnit = $this->large_unit_name ?: 'كرتون';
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

    public function clearanceDiscounts(): HasMany
    {
        return $this->hasMany(ClearanceDiscount::class);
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
