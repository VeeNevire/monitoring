<?php

namespace Database\Factories;

use App\Models\Mesin;
use App\Models\Product;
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
            'target_date' => today(),
            'target_open_batches' => 6,
            'jigs_per_batch' => 6,
            'stay_per_jig' => 250,
            'target_quantity' => 9000,
            'created_by' => User::factory()->supervisor(),
        ];
    }
}
