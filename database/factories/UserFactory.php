<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'full_name' => fake()->name(),
            'role' => Role::Operator,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Pengguna dengan peran tertentu.
     */
    public function role(Role $role): static
    {
        return $this->state(fn (array $attributes) => ['role' => $role]);
    }

    public function admin(): static
    {
        return $this->role(Role::Admin);
    }

    public function supervisor(): static
    {
        return $this->role(Role::Supervisor);
    }

    public function operator(): static
    {
        return $this->role(Role::Operator);
    }

    public function manager(): static
    {
        return $this->role(Role::Manager);
    }

    /**
     * Akun yang dinonaktifkan.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
