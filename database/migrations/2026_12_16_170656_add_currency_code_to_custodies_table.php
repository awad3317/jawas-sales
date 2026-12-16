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
        if (Schema::hasTable('custodies') && ! Schema::hasColumn('custodies', 'currency_code')) {
            Schema::table('custodies', function (Blueprint $table): void {
                $table->char('currency_code', 3)->default('SAR')->after('settlement_cycle_id')->index();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('custodies') && Schema::hasColumn('custodies', 'currency_code')) {
            Schema::table('custodies', function (Blueprint $table): void {
                $table->dropIndex(['currency_code']);
                $table->dropColumn('currency_code');
            });
        }
    }
};
