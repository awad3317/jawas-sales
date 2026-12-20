<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvoiceItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'invoice_id',
        'product_id',
        'unit_type',
        'quantity',
        'cartons_qty',
        'small_units_qty',
        'base_units_deducted',
        'unit_price_snapshot',
        'carton_price_snapshot',
        'small_unit_price_snapshot',
        'is_clearance',
        'clearance_discount_id',
        'distributor_clearance_id',
        'discount_amount_base',
        'line_total_base',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'cartons_qty' => 'integer',
            'small_units_qty' => 'integer',
            'base_units_deducted' => 'integer',
            'unit_price_snapshot' => 'decimal:2',
            'carton_price_snapshot' => 'decimal:2',
            'small_unit_price_snapshot' => 'decimal:2',
            'is_clearance' => 'boolean',
            'discount_amount_base' => 'decimal:2',
            'line_total_base' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function clearanceDiscount(): BelongsTo
    {
        return $this->belongsTo(ClearanceDiscount::class);
    }

    public function distributorClearance(): BelongsTo
    {
        return $this->belongsTo(DistributorProductClearance::class, 'distributor_clearance_id');
    }

    public function returnItems(): HasMany
    {
        return $this->hasMany(SalesReturnItem::class);
    }
}
