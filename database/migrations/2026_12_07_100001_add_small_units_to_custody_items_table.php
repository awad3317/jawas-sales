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
        Schema::table('custody_items', function (Blueprint $table): void {
            $table->unsignedInteger('cartons_qty')->default(0)->change();
            $table->unsignedInteger('small_units_qty')->default(0)->after('cartons_qty');
            $table->decimal('small_unit_price_snapshot', 12, 2)->default(0.00)->after('carton_price_snapshot');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('custody_items', function (Blueprint $table): void {
            $table->dropColumn(['small_units_qty', 'small_unit_price_snapshot']);
        });
    }
};
