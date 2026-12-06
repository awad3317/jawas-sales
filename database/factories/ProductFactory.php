<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'sku' => strtoupper(fake()->unique()->bothify('JWS-???-####')),
            'name' => 'صنف '.fake()->unique()->numerify('###'),
            'small_unit_name' => 'باكت',
            'large_unit_name' => 'كرتون',
            'units_per_carton' => 12,
            'small_unit_price' => 500.00,
            'carton_price' => 5800.00,
            'is_active' => true,
        ];
    }
}
