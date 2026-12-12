<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Currency;
use App\Models\CurrencyRateHistory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CleanStartSeeder extends Seeder
{
    /**
     * Seed a clean production-ready starting state (Admin + Currencies + Minimal Categories only).
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $now = now('Asia/Aden');

            // 1. Single System Admin Account (Zero demo regions/distributors)
            $admin = User::query()->updateOrCreate(
                ['phone' => '967781152674'],
                [
                    'name' => 'عوض لشرم',
                    'email' => 'admin@jawas-sales.local',
                    'password' => Hash::make('12121212'),
                    'role' => 'admin',
                    'region_id' => null,
                    'is_active' => true,
                ]
            );

            // 2. Essential Currencies (SAR base = 1.0000, YER = 530.0000 units per SAR, USD = 3.7500 SAR per USD)
            $currenciesData = [
                [
                    'code' => 'SAR',
                    'name_ar' => 'ريال سعودي',
                    'symbol' => 'ر.س',
                    'is_base' => true,
                    'exchange_rate' => '1.0000',
                    'rate_mode' => 'base',
                    'is_active' => true,
                ],
                [
                    'code' => 'YER',
                    'name_ar' => 'ريال يمني',
                    'symbol' => 'ر.ي',
                    'is_base' => false,
                    'exchange_rate' => '530.0000',
                    'rate_mode' => 'units_per_sar',
                    'is_active' => true,
                ],
                [
                    'code' => 'USD',
                    'name_ar' => 'دولار أمريكي',
                    'symbol' => '$',
                    'is_base' => false,
                    'exchange_rate' => '3.7500',
                    'rate_mode' => 'sar_per_unit',
                    'is_active' => true,
                ],
            ];

            foreach ($currenciesData as $currencyItem) {
                $currency = Currency::query()->updateOrCreate(
                    ['code' => $currencyItem['code']],
                    array_merge($currencyItem, [
                        'updated_by' => $admin->id,
                        'updated_at' => $now,
                    ])
                );

                if (CurrencyRateHistory::query()->where('currency_code', $currency->code)->doesntExist()) {
                    CurrencyRateHistory::recordRateChange($currency, $admin->id, $now->copy()->subDays(30));
                }
            }

            // 3. Minimal Default Categories (required by non-nullable products.category_id foreign key)
            $defaultCategories = [
                'مواد غذائية' => 1,
                'مشروبات وعصائر' => 2,
                'أخرى' => 3,
            ];

            foreach ($defaultCategories as $name => $sortOrder) {
                Category::query()->updateOrCreate(
                    ['name' => $name],
                    [
                        'sort_order' => $sortOrder,
                        'is_active' => true,
                    ]
                );
            }
        });
    }
}
