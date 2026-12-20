<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sales_returns')) {
            Schema::create('sales_returns', function (Blueprint $table): void {
                $table->engine('InnoDB');
                $table->id();
                $table->uuid('client_uuid')->unique();
                $table->string('return_number', 64)->unique();
                $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
                $table->foreignId('cycle_id')->constrained('settlement_cycles')->restrictOnDelete();
                $table->foreignId('distributor_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
                $table->string('settlement_type', 16);
                $table->char('currency_code', 3)->default('SAR');
                $table->decimal('total_amount', 12, 2);
                $table->decimal('total_amount_base', 14, 2)->default(0.00);
                $table->text('notes')->nullable();
                $table->timestamp('returned_at');
                $table->timestamps();

                $table->index(['cycle_id', 'settlement_type'], 'sr_cycle_settlement_idx');
                $table->index(['customer_id', 'returned_at'], 'sr_customer_returned_idx');
                $table->index(['distributor_id', 'returned_at'], 'sr_distributor_returned_idx');
                $table->index('invoice_id', 'sr_invoice_idx');
            });
        }

        if (! Schema::hasTable('sales_return_items')) {
            Schema::create('sales_return_items', function (Blueprint $table): void {
                $table->engine('InnoDB');
                $table->id();
                $table->foreignId('sales_return_id')->constrained('sales_returns')->cascadeOnDelete();
                $table->foreignId('invoice_item_id')->constrained('invoice_items')->restrictOnDelete();
                $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
                $table->char('currency_code', 3)->default('SAR');
                $table->unsignedInteger('cartons_qty')->default(0);
                $table->unsignedInteger('small_units_qty')->default(0);
                $table->unsignedInteger('units_per_carton_snapshot')->default(1);
                $table->unsignedInteger('total_base_units');
                $table->decimal('effective_carton_price', 12, 2)->default(0.00);
                $table->decimal('effective_small_unit_price', 12, 2)->default(0.00);
                $table->decimal('line_total', 12, 2);
                $table->timestamps();

                $table->index('invoice_item_id', 'sri_invoice_item_idx');
                $table->index('product_id', 'sri_product_idx');
            });
        }

        $driver = Schema::getConnection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true) && Schema::hasTable('customer_ledger_entries')) {
            DB::statement("ALTER TABLE customer_ledger_entries MODIFY COLUMN entry_type ENUM('invoice', 'payment', 'adjustment', 'opening_balance', 'return') NOT NULL");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('customer_ledger_entries')) {
            DB::table('customer_ledger_entries')
                ->where('entry_type', 'return')
                ->delete();

            $driver = Schema::getConnection()->getDriverName();
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement("ALTER TABLE customer_ledger_entries MODIFY COLUMN entry_type ENUM('invoice', 'payment', 'adjustment', 'opening_balance') NOT NULL");
            }
        }

        Schema::dropIfExists('sales_return_items');
        Schema::dropIfExists('sales_returns');
    }
};
