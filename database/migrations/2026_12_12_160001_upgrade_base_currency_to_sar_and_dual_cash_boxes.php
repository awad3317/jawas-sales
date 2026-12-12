<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('currencies', 'rate_mode')) {
            Schema::table('currencies', function (Blueprint $table): void {
                $table->string('rate_mode', 24)->default('sar_per_unit')->after('exchange_rate');
            });
        }

        if (! Schema::hasTable('currency_rate_histories')) {
            Schema::create('currency_rate_histories', function (Blueprint $table): void {
                $table->id();
                $table->char('currency_code', 3);
                $table->decimal('rate', 14, 4);
                $table->string('rate_mode', 24)->default('sar_per_unit');
                $table->dateTime('effective_from');
                $table->dateTime('effective_to')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->foreign('currency_code')->references('code')->on('currencies')->cascadeOnDelete();
                $table->index(['currency_code', 'effective_from', 'effective_to'], 'crh_code_effective_idx');
            });
        }

        Schema::table('invoices', function (Blueprint $table): void {
            if (! Schema::hasColumn('invoices', 'payment_currency_code')) {
                $table->char('payment_currency_code', 3)->nullable()->after('currency_code');
            }

            if (! Schema::hasColumn('invoices', 'exchange_rate_used')) {
                $table->decimal('exchange_rate_used', 14, 4)->nullable()->after('exchange_rate');
            }

            if (! Schema::hasColumn('invoices', 'rounding_diff_yer')) {
                $table->decimal('rounding_diff_yer', 12, 2)->default(0)->after('paid_amount_original');
            }
        });

        if (! Schema::hasColumn('payments', 'amount_sar')) {
            Schema::table('payments', function (Blueprint $table): void {
                $table->decimal('amount_sar', 14, 2)->nullable()->after('amount_base');
            });
        }

        Schema::table('settlement_cycles', function (Blueprint $table): void {
            if (! Schema::hasColumn('settlement_cycles', 'delivered_cash_yer')) {
                $table->decimal('delivered_cash_yer', 14, 2)->nullable()->after('cash_variance');
            }

            if (! Schema::hasColumn('settlement_cycles', 'delivered_cash_sar')) {
                $table->decimal('delivered_cash_sar', 14, 2)->nullable()->after('delivered_cash_yer');
            }

            if (! Schema::hasColumn('settlement_cycles', 'delivered_cash_usd')) {
                $table->decimal('delivered_cash_usd', 14, 2)->nullable()->after('delivered_cash_sar');
            }

            if (! Schema::hasColumn('settlement_cycles', 'cash_breakdown')) {
                $table->json('cash_breakdown')->nullable()->after('delivered_cash_usd');
            }
        });

        // Upgrade existing currencies cleanly if present (preserving seeded rates before converting)
        if (DB::table('currencies')->exists()) {
            $now = now();
            $sarRow = DB::table('currencies')->where('code', 'SAR')->first();
            $yerRow = DB::table('currencies')->where('code', 'YER')->first();
            $usdRow = DB::table('currencies')->where('code', 'USD')->first();

            $oldSarRateInYer = ($sarRow && (float) $sarRow->exchange_rate > 10.0)
                ? (float) $sarRow->exchange_rate
                : 530.0;

            DB::table('currencies')->where('code', 'SAR')->update([
                'name_ar' => 'ريال سعودي',
                'symbol' => 'ر.س',
                'is_base' => true,
                'exchange_rate' => '1.0000',
                'rate_mode' => 'base',
                'is_active' => true,
                'updated_at' => $now,
            ]);

            if ($yerRow) {
                $yerRate = (float) $yerRow->exchange_rate > 10.0
                    ? (float) $yerRow->exchange_rate
                    : $oldSarRateInYer;

                DB::table('currencies')->where('code', 'YER')->update([
                    'name_ar' => 'ريال يمني',
                    'symbol' => 'ر.ي',
                    'is_base' => false,
                    'exchange_rate' => number_format($yerRate, 4, '.', ''),
                    'rate_mode' => 'units_per_sar',
                    'is_active' => true,
                    'updated_at' => $now,
                ]);
            }

            if ($usdRow) {
                $usdRate = (float) $usdRow->exchange_rate > 20.0
                    ? 3.75
                    : (float) $usdRow->exchange_rate;

                DB::table('currencies')->where('code', 'USD')->update([
                    'name_ar' => 'دولار أمريكي',
                    'symbol' => '$',
                    'is_base' => false,
                    'exchange_rate' => number_format($usdRate, 4, '.', ''),
                    'rate_mode' => 'sar_per_unit',
                    'updated_at' => $now,
                ]);
            }

            if (! DB::table('currency_rate_histories')->exists()) {
                $effectiveFrom = $now->copy()->subDays(30);
                foreach (DB::table('currencies')->get() as $currencyRow) {
                    $code = strtoupper(trim((string) $currencyRow->code));
                    $mode = match (true) {
                        (bool) $currencyRow->is_base || $code === 'SAR' => 'base',
                        $code === 'YER' => 'units_per_sar',
                        default => 'sar_per_unit',
                    };

                    DB::table('currency_rate_histories')->insert([
                        'currency_code' => $code,
                        'rate' => $currencyRow->exchange_rate,
                        'rate_mode' => $mode,
                        'effective_from' => $effectiveFrom,
                        'effective_to' => null,
                        'created_by' => $currencyRow->updated_by,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        if (DB::table('payments')->whereNull('amount_sar')->exists()) {
            DB::table('payments')
                ->whereNull('amount_sar')
                ->update(['amount_sar' => DB::raw('amount_base')]);
        }
    }

    public function down(): void
    {
        Schema::table('settlement_cycles', function (Blueprint $table): void {
            foreach (['cash_breakdown', 'delivered_cash_usd', 'delivered_cash_sar', 'delivered_cash_yer'] as $column) {
                if (Schema::hasColumn('settlement_cycles', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        if (Schema::hasColumn('payments', 'amount_sar')) {
            Schema::table('payments', function (Blueprint $table): void {
                $table->dropColumn('amount_sar');
            });
        }

        Schema::table('invoices', function (Blueprint $table): void {
            foreach (['rounding_diff_yer', 'exchange_rate_used', 'payment_currency_code'] as $column) {
                if (Schema::hasColumn('invoices', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('currency_rate_histories');

        if (Schema::hasColumn('currencies', 'rate_mode')) {
            Schema::table('currencies', function (Blueprint $table): void {
                $table->dropColumn('rate_mode');
            });
        }
    }
};
