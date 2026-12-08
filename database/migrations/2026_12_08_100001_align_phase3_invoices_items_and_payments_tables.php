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
        Schema::table('invoices', function (Blueprint $table): void {
            $table->unsignedInteger('print_count')->default(0)->after('remaining_credit_base');
        });

        Schema::table('invoice_items', function (Blueprint $table): void {
            $table->enum('unit_type', ['carton', 'small', 'mixed'])->default('mixed')->change();
            $table->unsignedInteger('quantity')->default(0)->change();
            $table->decimal('unit_price_snapshot', 14, 2)->default(0.00)->change();

            $table->unsignedInteger('cartons_qty')->default(0)->after('quantity');
            $table->unsignedInteger('small_units_qty')->default(0)->after('cartons_qty');
            $table->decimal('carton_price_snapshot', 14, 2)->default(0.00)->after('unit_price_snapshot');
            $table->decimal('small_unit_price_snapshot', 14, 2)->default(0.00)->after('carton_price_snapshot');
            $table->decimal('discount_amount_base', 14, 2)->default(0.00)->after('clearance_discount_id');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->unsignedInteger('print_count')->default(0)->after('note');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn('print_count');
        });

        Schema::table('invoice_items', function (Blueprint $table): void {
            $table->dropColumn([
                'cartons_qty',
                'small_units_qty',
                'carton_price_snapshot',
                'small_unit_price_snapshot',
                'discount_amount_base',
            ]);
            $table->enum('unit_type', ['carton', 'small'])->change();
        });

        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropColumn('print_count');
        });
    }
};
