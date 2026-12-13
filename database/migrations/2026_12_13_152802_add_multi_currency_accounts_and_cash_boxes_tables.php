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

        if (! Schema::hasTable('customer_accounts')) {
            Schema::create('customer_accounts', function (Blueprint $table): void {
                $table->engine('InnoDB');
                $table->id();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->char('currency_code', 3)->index();
                $table->decimal('opening_balance', 14, 2)->default(0.00);
                $table->decimal('current_balance', 14, 2)->default(0.00);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['customer_id', 'currency_code'], 'customer_accounts_customer_currency_unique');
            });
        }

        if (Schema::hasTable('customers') && Schema::hasTable('customer_accounts')) {
            $hasOpeningBalance = Schema::hasColumn('customers', 'opening_balance');
            $columns = ['id', 'current_balance'];
            if ($hasOpeningBalance) {
                $columns[] = 'opening_balance';
            }

            $now = now();

            DB::table('customers')
                ->select($columns)
                ->orderBy('id')
                ->chunkById(200, function ($customers) use ($hasOpeningBalance, $now): void {
                    $rows = [];
                    foreach ($customers as $customer) {
                        $sarOpening = $hasOpeningBalance
                            ? number_format((float) ($customer->opening_balance ?? 0), 2, '.', '')
                            : '0.00';
                        $sarCurrent = number_format((float) ($customer->current_balance ?? 0), 2, '.', '');

                        $rows[] = [
                            'customer_id' => $customer->id,
                            'currency_code' => 'SAR',
                            'opening_balance' => $sarOpening,
                            'current_balance' => $sarCurrent,
                            'is_active' => true,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];

                        $rows[] = [
                            'customer_id' => $customer->id,
                            'currency_code' => 'YER',
                            'opening_balance' => '0.00',
                            'current_balance' => '0.00',
                            'is_active' => true,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if ($rows !== []) {
                        DB::table('customer_accounts')->insertOrIgnore($rows);
                    }
                });
        }

        if (! Schema::hasTable('cycle_cash_boxes')) {
            Schema::create('cycle_cash_boxes', function (Blueprint $table): void {
                $table->engine('InnoDB');
                $table->id();
                $table->foreignId('settlement_cycle_id')->constrained('settlement_cycles')->cascadeOnDelete();
                $table->char('currency_code', 3);
                $table->decimal('expected_amount', 14, 2)->default(0.00);
                $table->decimal('delivered_amount', 14, 2)->default(0.00);
                $table->timestamps();

                $table->unique(['settlement_cycle_id', 'currency_code'], 'cycle_cash_boxes_cycle_currency_unique');
            });
        }

        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'currency_code')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->char('currency_code', 3)->default('SAR')->after('carton_price')->index();
            });
        }

        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table): void {
                if (! Schema::hasColumn('invoices', 'customer_account_id')) {
                    $table->foreignId('customer_account_id')
                        ->nullable()
                        ->after('customer_id')
                        ->constrained('customer_accounts')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('invoices', 'currency_code')) {
                    $table->char('currency_code', 3)->default('SAR')->after('payment_type')->index();
                }

                if (! Schema::hasColumn('invoices', 'checkout_group_uuid')) {
                    $table->uuid('checkout_group_uuid')->nullable()->after('client_uuid')->index();
                }
            });

            if (in_array($driver, ['mysql', 'mariadb'], true) && Schema::hasColumn('invoices', 'currency_code')) {
                DB::statement("ALTER TABLE invoices MODIFY COLUMN currency_code CHAR(3) NOT NULL DEFAULT 'SAR'");
            }
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table): void {
                if (! Schema::hasColumn('payments', 'customer_account_id')) {
                    $table->foreignId('customer_account_id')
                        ->nullable()
                        ->after('customer_id')
                        ->constrained('customer_accounts')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('payments', 'paid_currency_code')) {
                    $table->char('paid_currency_code', 3)->default('SAR')->after('currency_code');
                }

                if (! Schema::hasColumn('payments', 'paid_amount')) {
                    $table->decimal('paid_amount', 14, 2)->nullable()->after('paid_currency_code');
                }

                if (! Schema::hasColumn('payments', 'exchange_rate')) {
                    $table->decimal('exchange_rate', 14, 4)->default(1.0000);
                }

                if (! Schema::hasColumn('payments', 'account_amount')) {
                    $table->decimal('account_amount', 14, 2)->nullable()->after('amount_base');
                }
            });

            if (in_array($driver, ['mysql', 'mariadb'], true) && Schema::hasColumn('payments', 'exchange_rate')) {
                DB::statement('ALTER TABLE payments MODIFY COLUMN exchange_rate DECIMAL(14, 4) NOT NULL DEFAULT 1.0000');
            }
        }

        if (Schema::hasTable('customer_ledger_entries')) {
            Schema::table('customer_ledger_entries', function (Blueprint $table): void {
                if (! Schema::hasColumn('customer_ledger_entries', 'customer_account_id')) {
                    $table->foreignId('customer_account_id')
                        ->nullable()
                        ->after('customer_id')
                        ->constrained('customer_accounts')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('customer_ledger_entries', 'currency_code')) {
                    $table->char('currency_code', 3)->default('SAR')->after('reference_id')->index();
                }
            });

            if (in_array($driver, ['mysql', 'mariadb'], true) && Schema::hasColumn('customer_ledger_entries', 'currency_code')) {
                DB::statement("ALTER TABLE customer_ledger_entries MODIFY COLUMN currency_code CHAR(3) NOT NULL DEFAULT 'SAR'");
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('customer_ledger_entries') && Schema::hasColumn('customer_ledger_entries', 'customer_account_id')) {
            Schema::table('customer_ledger_entries', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('customer_account_id');
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table): void {
                if (Schema::hasColumn('payments', 'customer_account_id')) {
                    $table->dropConstrainedForeignId('customer_account_id');
                }
                foreach (['account_amount', 'paid_amount', 'paid_currency_code'] as $column) {
                    if (Schema::hasColumn('payments', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table): void {
                if (Schema::hasColumn('invoices', 'customer_account_id')) {
                    $table->dropConstrainedForeignId('customer_account_id');
                }
                if (Schema::hasColumn('invoices', 'checkout_group_uuid')) {
                    $table->dropColumn('checkout_group_uuid');
                }
            });
        }

        if (Schema::hasTable('products') && Schema::hasColumn('products', 'currency_code')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropColumn('currency_code');
            });
        }

        Schema::dropIfExists('cycle_cash_boxes');
        Schema::dropIfExists('customer_accounts');
    }
};
