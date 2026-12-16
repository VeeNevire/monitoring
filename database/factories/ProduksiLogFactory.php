<?php

namespace Database\Factories;

use App\Enums\ProduksiStatus;
use App\Models\Mesin;
use App\Models\Product;
use App\Models\ProduksiLog;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProduksiLog>
 */
class ProduksiLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $good = fake()->numberBetween(50, 1000);
        $reject = fake()->numberBetween(0, 50);

        return [
            'mesin_id' => Mesin::factory(),
            'product_id' => Product::factory(),
            'shift_id' => Shift::factory(),
            'user_id' => User::factory()->operator(),
            'target_id' => null,
            'production_date' => today(),
            'good_quantity' => $good,
            'reject_quantity' => $reject,
            'total_quantity' => $good + $reject,
            'notes' => null,
            'status' => ProduksiStatus::Pending,
        ];
    }

    /**
     * Catatan yang sudah diverifikasi supervisor.
     */
    public function verified(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ProduksiStatus::Verified,
            'verified_by' => User::factory()->supervisor(),
            'verified_at' => now(),
        ]);
    }
}
