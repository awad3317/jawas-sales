<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'major_unit_name')) {
                $table->string('major_unit_name', 50)
                    ->default('كرتون')
                    ->after('sku');
            }
        });

        DB::table('products')
            ->whereNotNull('large_unit_name')
            ->where('large_unit_name', '!=', '')
            ->update(['major_unit_name' => DB::raw('large_unit_name')]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            if (Schema::hasColumn('products', 'major_unit_name')) {
                $table->dropColumn('major_unit_name');
            }
        });
    }
};
