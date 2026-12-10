<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distributor_product_clearances', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('distributor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('settlement_cycle_id')->nullable()->constrained('settlement_cycles')->nullOnDelete();
            $table->decimal('clearance_price', 12, 2);
            $table->unsignedInteger('max_cartons');
            $table->unsignedInteger('used_cartons')->default(0);
            $table->string('reason', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();

            $table->index(['distributor_id', 'product_id', 'is_active'], 'dpc_dist_prod_active_idx');
            $table->index(['settlement_cycle_id', 'is_active'], 'dpc_cycle_active_idx');
        });

        Schema::table('invoice_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('invoice_items', 'distributor_clearance_id')) {
                $table->foreignId('distributor_clearance_id')
                    ->nullable()
                    ->after('clearance_discount_id')
                    ->constrained('distributor_product_clearances')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table): void {
            if (Schema::hasColumn('invoice_items', 'distributor_clearance_id')) {
                $table->dropConstrainedForeignId('distributor_clearance_id');
            }
        });

        Schema::dropIfExists('distributor_product_clearances');
    }
};
