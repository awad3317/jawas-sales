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
        if (! Schema::hasTable('distributor_region')) {
            Schema::create('distributor_region', function (Blueprint $table): void {
                $table->engine('InnoDB');
                $table->id();
                $table->foreignId('distributor_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('region_id')->constrained('regions')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['distributor_id', 'region_id']);
            });
        }

        // Production-safe backfill so existing live deployments continue working seamlessly after migration
        if (DB::table('distributor_region')->count() === 0) {
            $distributorIds = DB::table('users')
                ->where('role', 'distributor')
                ->pluck('id');

            $activeRegionIds = DB::table('regions')
                ->where('is_active', true)
                ->pluck('id');

            if ($distributorIds->isNotEmpty() && $activeRegionIds->isNotEmpty()) {
                $now = now();
                $rows = [];
                foreach ($distributorIds as $distributorId) {
                    foreach ($activeRegionIds as $regionId) {
                        $rows[] = [
                            'distributor_id' => $distributorId,
                            'region_id' => $regionId,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
                DB::table('distributor_region')->insert($rows);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('distributor_region');
    }
};
