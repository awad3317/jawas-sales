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
        $targets = [
            ['table' => 'invoices', 'after' => 'invoice_number', 'index' => 'invoices_offline_reference_idx'],
            ['table' => 'payments', 'after' => 'receipt_number', 'index' => 'payments_offline_reference_idx'],
            ['table' => 'sales_returns', 'after' => 'return_number', 'index' => 'sales_returns_offline_reference_idx'],
        ];

        foreach ($targets as $target) {
            $tableName = $target['table'];
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            if (! Schema::hasColumn($tableName, 'offline_reference')) {
                Schema::table($tableName, function (Blueprint $table) use ($target): void {
                    $table->string('offline_reference', 60)
                        ->nullable()
                        ->after($target['after']);
                });
            }

            $existingIndexes = array_column(Schema::getIndexes($tableName), 'name');
            if (! in_array($target['index'], $existingIndexes, true)) {
                Schema::table($tableName, function (Blueprint $table) use ($target): void {
                    $table->index('offline_reference', $target['index']);
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $targets = [
            ['table' => 'invoices', 'index' => 'invoices_offline_reference_idx'],
            ['table' => 'payments', 'index' => 'payments_offline_reference_idx'],
            ['table' => 'sales_returns', 'index' => 'sales_returns_offline_reference_idx'],
        ];

        foreach ($targets as $target) {
            $tableName = $target['table'];
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $existingIndexes = array_column(Schema::getIndexes($tableName), 'name');
            if (in_array($target['index'], $existingIndexes, true)) {
                Schema::table($tableName, function (Blueprint $table) use ($target): void {
                    $table->dropIndex($target['index']);
                });
            }

            if (Schema::hasColumn($tableName, 'offline_reference')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropColumn('offline_reference');
                });
            }
        }
    }
};
