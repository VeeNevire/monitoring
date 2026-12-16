<?php

namespace Database\Factories;

use App\Enums\MachineProcessType;
use App\Enums\MachineStatus;
use App\Models\Mesin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mesin>
 */
class MesinFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'MCH-'.fake()->unique()->numerify('###'),
            'name' => 'Mesin '.fake()->unique()->words(2, true),
            'process_type' => MachineProcessType::Gerek,
            'status' => MachineStatus::Idle,
            'capacity_per_hour' => fake()->numberBetween(60, 150),
        ];
    }

    /**
     * Mesin dengan status tertentu.
     */
    public function status(MachineStatus $status): static
    {
        return $this->state(fn (array $attributes) => ['status' => $status]);
    }
}
