<?php

namespace Database\Factories;

use App\Models\DowntimeReason;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DowntimeReason>
 */
class DowntimeReasonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('???-###'),
            'category' => fake()->randomElement(DowntimeReason::CATEGORIES),
            'description' => fake()->sentence(),
        ];
    }
}
