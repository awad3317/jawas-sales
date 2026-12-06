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
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('distributor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('settlement_cycle_id')->constrained('settlement_cycles')->restrictOnDelete();
            $table->enum('movement_type', [
                'custody_in',
                'sale_out',
                'return_in',
                'damaged_out',
                'settlement_carryover',
                'admin_adjustment',
            ]);
            $table->string('reference_type', 40);
            $table->unsignedBigInteger('reference_id');
            $table->integer('quantity_change');
            $table->integer('balance_after');
            $table->timestamp('device_created_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['distributor_id', 'product_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
