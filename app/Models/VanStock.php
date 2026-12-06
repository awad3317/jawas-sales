<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VanStock extends Model
{
    public const CREATED_AT = null;

    protected $fillable = [
        'distributor_id',
        'product_id',
        'quantity_base_units',
        'updated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity_base_units' => 'integer',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Convert current van base units into cartons and packets.
     *
     * @return array{cartons: int, packets: int}
     */
    public function splitBaseUnits(): array
    {
        $baseUnits = (int) $this->quantity_base_units;
        $unitsPerCarton = max(1, (int) ($this->product?->units_per_carton ?? 1));

        return [
            'cartons' => intdiv($baseUnits, $unitsPerCarton),
            'packets' => $baseUnits % $unitsPerCarton,
        ];
    }

    public function cartonsCount(): int
    {
        return $this->splitBaseUnits()['cartons'];
    }

    public function packetsCount(): int
    {
        return $this->splitBaseUnits()['packets'];
    }

    public function formatStock(): string
    {
        if ($this->product) {
            return $this->product->formatStock((int) $this->quantity_base_units);
        }

        return "{$this->quantity_base_units} باكت";
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributor_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
