<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة '.fake()->name(),
            'phone' => fake()->numerify('96777#######'),
            'region_id' => Region::factory(),
            'address' => null,
            'created_by' => User::factory(),
            'credit_limit' => 200000.00,
            'current_balance' => 0.00,
            'last_transaction_at' => null,
            'is_active' => true,
            'device_created_at' => now(),
            'synced_at' => now(),
        ];
    }
}
