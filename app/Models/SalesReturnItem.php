<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesReturnItem extends Model
{
    protected $fillable = [
        'sales_return_id',
        'invoice_item_id',
        'product_id',
        'currency_code',
        'cartons_qty',
        'small_units_qty',
        'units_per_carton_snapshot',
        'total_base_units',
        'effective_carton_price',
        'effective_small_unit_price',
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
            'units_per_carton_snapshot' => 'integer',
            'total_base_units' => 'integer',
            'effective_carton_price' => 'decimal:2',
            'effective_small_unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function salesReturn(): BelongsTo
    {
        return $this->belongsTo(SalesReturn::class);
    }

    public function invoiceItem(): BelongsTo
    {
        return $this->belongsTo(InvoiceItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
