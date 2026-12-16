<?php

namespace Database\Factories;

use App\Enums\DowntimeStatus;
use App\Models\DowntimeLog;
use App\Models\DowntimeReason;
use App\Models\Mesin;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DowntimeLog>
 */
class DowntimeLogFactory extends Factory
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
            'shift_id' => null,
            'reason_id' => DowntimeReason::factory(),
            'user_id' => User::factory()->operator(),
            'start_time' => now()->subMinutes(30),
            'end_time' => null,
            'duration_minutes' => null,
            'action_taken' => null,
            'status' => DowntimeStatus::Open,
            'resolved_by' => null,
        ];
    }

    /**
     * Downtime yang sudah selesai dengan durasi tertentu.
     */
    public function resolved(int $durationMinutes = 30): static
    {
        return $this->state(fn (array $attributes) => [
            'start_time' => now()->subMinutes($durationMinutes + 5),
            'end_time' => now()->subMinutes(5),
            'duration_minutes' => $durationMinutes,
            'action_taken' => 'Perbaikan selesai',
            'status' => DowntimeStatus::Resolved,
        ]);
    }
}
