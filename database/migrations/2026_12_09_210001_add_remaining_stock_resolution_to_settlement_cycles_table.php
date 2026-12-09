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
        Schema::table('settlement_cycles', function (Blueprint $table): void {
            $table->string('remaining_stock_action', 30)->default('none')->after('cash_variance');
            $table->decimal('remaining_stock_value_yer', 14, 2)->default(0.00)->after('remaining_stock_action');
            $table->json('remaining_stock_snapshot')->nullable()->after('remaining_stock_value_yer');
            $table->foreignId('carried_over_from_cycle_id')
                ->nullable()
                ->after('remaining_stock_snapshot')
                ->constrained('settlement_cycles')
                ->nullOnDelete();
            $table->foreignId('carried_over_to_cycle_id')
                ->nullable()
                ->after('carried_over_from_cycle_id')
                ->constrained('settlement_cycles')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('settlement_cycles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('carried_over_to_cycle_id');
            $table->dropConstrainedForeignId('carried_over_from_cycle_id');
            $table->dropColumn([
                'remaining_stock_action',
                'remaining_stock_value_yer',
                'remaining_stock_snapshot',
            ]);
        });
    }
};
