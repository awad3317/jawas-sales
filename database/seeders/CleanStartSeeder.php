<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Currency;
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

            // 2. Essential Currencies (YER base = 1.0000, SAR = 530.0000, USD = 2000.0000)
            $currenciesData = [
                [
                    'code' => 'YER',
                    'name_ar' => 'ريال يمني',
                    'symbol' => 'ر.ي',
                    'is_base' => true,
                    'exchange_rate' => '1.0000',
                    'is_active' => true,
                ],
                [
                    'code' => 'SAR',
                    'name_ar' => 'ريال سعودي',
                    'symbol' => 'ر.س',
                    'is_base' => false,
                    'exchange_rate' => '530.0000',
                    'is_active' => true,
                ],
                [
                    'code' => 'USD',
                    'name_ar' => 'دولار أمريكي',
                    'symbol' => '$',
                    'is_base' => false,
                    'exchange_rate' => '2000.0000',
                    'is_active' => true,
                ],
            ];

            foreach ($currenciesData as $currencyItem) {
                Currency::query()->updateOrCreate(
                    ['code' => $currencyItem['code']],
                    array_merge($currencyItem, [
                        'updated_by' => $admin->id,
                        'updated_at' => $now,
                    ])
                );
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
