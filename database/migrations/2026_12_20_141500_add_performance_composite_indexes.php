<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index specifications keyed by table => list of [indexName, columns].
     *
     * @return array<string, list<array{name: string, columns: list<string>}>>
     */
    private function indexDefinitions(): array
    {
        return [
            'invoices' => [
                ['name' => 'invoices_customer_created_idx', 'columns' => ['customer_id', 'created_at']],
                ['name' => 'invoices_cycle_created_idx', 'columns' => ['settlement_cycle_id', 'created_at']],
                ['name' => 'invoices_distributor_created_idx', 'columns' => ['distributor_id', 'created_at']],
            ],
            'invoice_items' => [
                ['name' => 'invoice_items_invoice_product_idx', 'columns' => ['invoice_id', 'product_id']],
            ],
            'payments' => [
                ['name' => 'payments_customer_created_idx', 'columns' => ['customer_id', 'created_at']],
                ['name' => 'payments_cycle_created_idx', 'columns' => ['settlement_cycle_id', 'created_at']],
            ],
            'sales_returns' => [
                ['name' => 'sr_customer_returned_idx', 'columns' => ['customer_id', 'returned_at']],
                ['name' => 'sr_cycle_returned_idx', 'columns' => ['cycle_id', 'returned_at']],
                ['name' => 'sr_settlement_cycle_returned_idx', 'columns' => ['settlement_cycle_id', 'returned_at']],
                ['name' => 'sr_invoice_idx', 'columns' => ['invoice_id']],
            ],
            'sales_return_items' => [
                ['name' => 'sri_invoice_item_idx', 'columns' => ['invoice_item_id']],
                ['name' => 'sri_sales_return_idx', 'columns' => ['sales_return_id']],
            ],
            'customer_ledger_entries' => [
                ['name' => 'cle_customer_created_idx', 'columns' => ['customer_id', 'created_at']],
                ['name' => 'cle_customer_type_created_idx', 'columns' => ['customer_id', 'entry_type', 'created_at']],
            ],
            'van_stocks' => [
                ['name' => 'van_stocks_cycle_product_idx', 'columns' => ['settlement_cycle_id', 'product_id']],
            ],
            'settlement_cycles' => [
                ['name' => 'settlement_cycles_dist_status_idx', 'columns' => ['distributor_id', 'status']],
            ],
        ];
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->indexDefinitions() as $tableName => $definitions) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $existingIndexes = Schema::getIndexes($tableName);
            $existingColumnSets = [];
            $existingNames = [];

            foreach ($existingIndexes as $index) {
                $existingNames[strtolower((string) $index['name'])] = true;
                $cols = array_map(static fn (mixed $col): string => strtolower((string) $col), $index['columns']);
                $existingColumnSets[] = $cols;
            }

            $toAdd = [];
            foreach ($definitions as $def) {
                $indexName = $def['name'];
                $columns = $def['columns'];

                if (isset($existingNames[strtolower($indexName)])) {
                    continue;
                }

                $allColumnsExist = true;
                foreach ($columns as $column) {
                    if (! Schema::hasColumn($tableName, $column)) {
                        $allColumnsExist = false;
                        break;
                    }
                }
                if (! $allColumnsExist) {
                    continue;
                }

                $targetLower = array_map('strtolower', $columns);
                $alreadyCovered = false;
                foreach ($existingColumnSets as $existingCols) {
                    if ($existingCols === $targetLower) {
                        $alreadyCovered = true;
                        break;
                    }
                }
                if ($alreadyCovered) {
                    continue;
                }

                $toAdd[] = $def;
                $existingColumnSets[] = $targetLower;
                $existingNames[strtolower($indexName)] = true;
            }

            if ($toAdd === []) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($toAdd): void {
                foreach ($toAdd as $def) {
                    $table->index($def['columns'], $def['name']);
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $managedNames = [
            'invoices' => [
                'invoices_customer_created_idx',
                'invoices_cycle_created_idx',
                'invoices_distributor_created_idx',
            ],
            'invoice_items' => [
                'invoice_items_invoice_product_idx',
            ],
            'payments' => [
                'payments_customer_created_idx',
                'payments_cycle_created_idx',
            ],
            'sales_returns' => [
                'sr_cycle_returned_idx',
                'sr_settlement_cycle_returned_idx',
            ],
            'customer_ledger_entries' => [
                'cle_customer_type_created_idx',
            ],
            'van_stocks' => [
                'van_stocks_cycle_product_idx',
            ],
        ];

        foreach ($managedNames as $tableName => $indexNames) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $existingNames = array_map(
                static fn (array $index): string => strtolower((string) $index['name']),
                Schema::getIndexes($tableName)
            );

            $toDrop = array_values(array_filter(
                $indexNames,
                static fn (string $name): bool => in_array(strtolower($name), $existingNames, true)
            ));

            if ($toDrop === []) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($toDrop): void {
                foreach ($toDrop as $name) {
                    $table->dropIndex($name);
                }
            });
        }
    }
};
