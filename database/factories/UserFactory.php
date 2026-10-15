<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        // Последнее посещение — после регистрации
        $registeredAt = fake()->dateTimeBetween('-40 days', '-1 day');

        return [
            'role_id' => fn () => Role::firstOrCreate(['code' => Role::LEARNER], ['name' => 'Ученик'])->id,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'is_blocked' => false,
            'daily_new_limit' => 10,
            'last_active_at' => fake()->dateTimeBetween($registeredAt),
            'remember_token' => Str::random(10),
            'created_at' => $registeredAt,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(['code' => Role::ADMIN], ['name' => 'Администратор'])->id,
        ]);
    }

    public function blocked(): static
    {
        return $this->state(fn () => ['is_blocked' => true]);
    }
}
