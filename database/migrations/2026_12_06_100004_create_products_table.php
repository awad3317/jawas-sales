<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('sku', 50)->nullable()->unique();
            $table->string('name', 150)->index();
            $table->string('small_unit_name', 30)->default('باكت');
            $table->string('large_unit_name', 30)->default('كرتون');
            $table->unsignedSmallInteger('units_per_carton');
            $table->decimal('small_unit_price', 14, 2);
            $table->decimal('carton_price', 14, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE products ADD CONSTRAINT products_units_per_carton_chk CHECK (units_per_carton >= 1)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
