<?php

namespace Database\Factories;

use App\Models\Mesin;
use App\Models\Product;
use App\Models\Shift;
use App\Models\TargetProduksi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TargetProduksi>
 */
class TargetProduksiFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mesin_id' => Mesin::factory(),
            'product_id' => Product::factory(),
            'shift_id' => Shift::factory(),
            'target_date' => today(),
            'target_quantity' => fake()->numberBetween(500, 2000),
            'created_by' => User::factory()->supervisor(),
        ];
    }
}
