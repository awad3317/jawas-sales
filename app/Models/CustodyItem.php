<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustodyItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'custody_id',
        'product_id',
        'currency_code',
        'cartons_qty',
        'small_units_qty',
        'base_units_qty',
        'carton_price_snapshot',
        'small_unit_price_snapshot',
        'line_total',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cartons_qty' => 'integer',
            'small_units_qty' => 'integer',
            'base_units_qty' => 'integer',
            'carton_price_snapshot' => 'decimal:2',
            'small_unit_price_snapshot' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function custody(): BelongsTo
    {
        return $this->belongsTo(Custody::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
