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
        Schema::create('clearance_discounts', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('distributor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->decimal('clearance_carton_price', 14, 2);
            $table->unsignedInteger('max_base_units');
            $table->unsignedInteger('used_base_units')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['product_id', 'distributor_id', 'is_active'], 'clearance_discounts_prod_dist_active_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clearance_discounts');
    }
};
