<?php

use App\Services\StatementService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE customer_ledger_entries MODIFY COLUMN entry_type ENUM('invoice', 'payment', 'adjustment', 'opening_balance') NOT NULL");
            DB::statement('ALTER TABLE customer_ledger_entries MODIFY COLUMN reference_id BIGINT UNSIGNED NULL');
            DB::statement('ALTER TABLE customer_ledger_entries MODIFY COLUMN distributor_id BIGINT UNSIGNED NULL');
            DB::statement('ALTER TABLE customer_ledger_entries MODIFY COLUMN settlement_cycle_id BIGINT UNSIGNED NULL');
        }

        StatementService::reconcileAllOpeningBalances();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('customer_ledger_entries')
            ->where('entry_type', 'opening_balance')
            ->delete();
    }
};
