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
        Schema::table('customers', function (Blueprint $table): void {
            if (! Schema::hasColumn('customers', 'balance_yer')) {
                $table->decimal('balance_yer', 14, 2)->default(0.00)->after('current_balance');
                $table->index(['region_id', 'balance_yer'], 'customers_region_balance_yer_idx');
            }
        });

        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'currency_code')) {
                $table->string('currency_code', 10)->default('SAR')->after('carton_price');
            }
        });

        Schema::table('custodies', function (Blueprint $table): void {
            if (! Schema::hasColumn('custodies', 'currency_code')) {
                $table->string('currency_code', 10)->default('SAR')->after('paper_invoice_number');
            }
        });

        Schema::table('custody_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('custody_items', 'currency_code')) {
                $table->string('currency_code', 10)->default('SAR')->after('product_id');
            }
        });

        if (DB::getDriverName() === 'mysql' && Schema::hasColumn('invoices', 'currency_code')) {
            DB::statement("ALTER TABLE invoices ALTER COLUMN currency_code SET DEFAULT 'SAR'");
        }

        Schema::table('payments', function (Blueprint $table): void {
            if (! Schema::hasColumn('payments', 'target_currency_code')) {
                $table->string('target_currency_code', 10)->default('SAR')->after('currency_code');
            }
            if (! Schema::hasColumn('payments', 'target_amount')) {
                $table->decimal('target_amount', 14, 2)->nullable()->after('amount_sar');
            }
        });

        DB::statement("UPDATE payments SET target_currency_code = 'SAR', target_amount = COALESCE(amount_sar, amount_base) WHERE target_amount IS NULL");

        Schema::table('customer_ledger_entries', function (Blueprint $table): void {
            if (! Schema::hasColumn('customer_ledger_entries', 'account_currency_code')) {
                $table->string('account_currency_code', 10)->default('SAR')->after('currency_code');
                $table->index(['customer_id', 'account_currency_code', 'id'], 'cle_customer_acct_currency_idx');
            }
        });

        DB::statement("UPDATE customer_ledger_entries SET account_currency_code = 'SAR' WHERE account_currency_code IS NULL OR account_currency_code = ''");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customer_ledger_entries', function (Blueprint $table): void {
            if (Schema::hasColumn('customer_ledger_entries', 'account_currency_code')) {
                $table->dropIndex('cle_customer_acct_currency_idx');
                $table->dropColumn('account_currency_code');
            }
        });

        Schema::table('payments', function (Blueprint $table): void {
            $dropCols = [];
            if (Schema::hasColumn('payments', 'target_currency_code')) {
                $dropCols[] = 'target_currency_code';
            }
            if (Schema::hasColumn('payments', 'target_amount')) {
                $dropCols[] = 'target_amount';
            }
            if ($dropCols !== []) {
                $table->dropColumn($dropCols);
            }
        });

        Schema::table('custody_items', function (Blueprint $table): void {
            if (Schema::hasColumn('custody_items', 'currency_code')) {
                $table->dropColumn('currency_code');
            }
        });

        Schema::table('custodies', function (Blueprint $table): void {
            if (Schema::hasColumn('custodies', 'currency_code')) {
                $table->dropColumn('currency_code');
            }
        });

        Schema::table('products', function (Blueprint $table): void {
            if (Schema::hasColumn('products', 'currency_code')) {
                $table->dropColumn('currency_code');
            }
        });

        Schema::table('customers', function (Blueprint $table): void {
            if (Schema::hasColumn('customers', 'balance_yer')) {
                $table->dropIndex('customers_region_balance_yer_idx');
                $table->dropColumn('balance_yer');
            }
        });
    }
};
