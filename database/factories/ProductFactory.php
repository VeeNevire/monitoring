<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => 'PRD-'.fake()->unique()->bothify('????-##'),
            'name' => fake()->words(3, true),
            'cycle_time' => fake()->randomFloat(1, 2, 10),
            'description' => fake()->sentence(),
        ];
    }
}
