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
        $driver = Schema::getConnection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE payments MODIFY COLUMN distributor_id BIGINT UNSIGNED NULL');
            DB::statement('ALTER TABLE payments MODIFY COLUMN settlement_cycle_id BIGINT UNSIGNED NULL');

            return;
        }

        Schema::table('payments', function (Blueprint $table): void {
            $table->unsignedBigInteger('distributor_id')->nullable()->change();
            $table->unsignedBigInteger('settlement_cycle_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep columns nullable defensively when rolling back on populated ledgers.
    }
};
