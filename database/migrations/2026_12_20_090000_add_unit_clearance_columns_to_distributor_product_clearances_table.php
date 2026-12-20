<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('distributor_product_clearances')) {
            return;
        }

        Schema::table('distributor_product_clearances', function (Blueprint $table): void {
            if (! Schema::hasColumn('distributor_product_clearances', 'clearance_unit_price')) {
                $table->decimal('clearance_unit_price', 12, 2)->nullable()->after('clearance_price');
            }

            if (! Schema::hasColumn('distributor_product_clearances', 'max_base_units')) {
                $table->unsignedInteger('max_base_units')->nullable()->after('max_cartons');
            }

            if (! Schema::hasColumn('distributor_product_clearances', 'used_base_units')) {
                $table->unsignedInteger('used_base_units')->default(0)->after('used_cartons');
            }
        });

        $rows = DB::table('distributor_product_clearances as dpc')
            ->leftJoin('products as p', 'p.id', '=', 'dpc.product_id')
            ->select([
                'dpc.id',
                'dpc.clearance_price',
                'dpc.clearance_unit_price',
                'dpc.max_cartons',
                'dpc.used_cartons',
                'dpc.max_base_units',
                'dpc.used_base_units',
                'p.units_per_carton',
                'p.is_carton_only',
            ])
            ->get();

        foreach ($rows as $row) {
            $upc = max(1, (int) ($row->units_per_carton ?? 1));
            $isCartonOnly = (bool) ($row->is_carton_only ?? false) || $upc === 1;

            $maxBaseUnits = $row->max_base_units !== null
                ? (int) $row->max_base_units
                : ((int) $row->max_cartons * $upc);

            $usedBaseUnits = max(
                (int) ($row->used_base_units ?? 0),
                (int) $row->used_cartons * $upc
            );

            $unitPrice = $row->clearance_unit_price;
            if ($isCartonOnly) {
                $unitPrice = null;
            } elseif ($unitPrice === null && (float) $row->clearance_price > 0.0) {
                $unitPrice = number_format(round((float) $row->clearance_price / $upc, 2), 2, '.', '');
            }

            DB::table('distributor_product_clearances')
                ->where('id', $row->id)
                ->update([
                    'clearance_unit_price' => $unitPrice,
                    'max_base_units' => $maxBaseUnits,
                    'used_base_units' => $usedBaseUnits,
                ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('distributor_product_clearances')) {
            return;
        }

        Schema::table('distributor_product_clearances', function (Blueprint $table): void {
            $columnsToDrop = [];
            foreach (['clearance_unit_price', 'max_base_units', 'used_base_units'] as $col) {
                if (Schema::hasColumn('distributor_product_clearances', $col)) {
                    $columnsToDrop[] = $col;
                }
            }

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
