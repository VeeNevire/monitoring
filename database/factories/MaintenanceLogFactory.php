<?php

namespace Database\Factories;

use App\Enums\MaintenanceType;
use App\Models\MaintenanceLog;
use App\Models\Mesin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceLog>
 */
class MaintenanceLogFactory extends Factory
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
            'maintenance_type' => MaintenanceType::Preventive,
            'description' => fake()->sentence(),
            'start_time' => now()->subHours(2),
            'end_time' => now()->subHour(),
            'cost' => fake()->randomFloat(2, 100000, 5000000),
            'performed_by' => fake()->name(),
        ];
    }
}
