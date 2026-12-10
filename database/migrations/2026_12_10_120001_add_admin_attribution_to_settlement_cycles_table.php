<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settlement_cycles', function (Blueprint $table): void {
            if (! Schema::hasColumn('settlement_cycles', 'opened_by')) {
                $table->foreignId('opened_by')
                    ->nullable()
                    ->after('distributor_id')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('settlement_cycles', function (Blueprint $table): void {
            if (Schema::hasColumn('settlement_cycles', 'opened_by')) {
                $table->dropConstrainedForeignId('opened_by');
            }
        });
    }
};
