<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('invoice_items', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->enum('unit_type', ['carton', 'small']);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('base_units_deducted');
            $table->decimal('unit_price_snapshot', 14, 2);
            $table->boolean('is_clearance')->default(false);
            $table->foreignId('clearance_discount_id')->nullable()->constrained('clearance_discounts')->restrictOnDelete();
            $table->decimal('line_total_base', 14, 2);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
