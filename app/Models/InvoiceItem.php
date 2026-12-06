<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'invoice_id',
        'product_id',
        'unit_type',
        'quantity',
        'base_units_deducted',
        'unit_price_snapshot',
        'is_clearance',
        'clearance_discount_id',
        'line_total_base',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'base_units_deducted' => 'integer',
            'unit_price_snapshot' => 'decimal:2',
            'is_clearance' => 'boolean',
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
}
