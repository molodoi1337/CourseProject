<?php

namespace Database\Factories;

use App\Models\Deck;
use App\Models\Language;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deck>
 */
class DeckFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'language_id' => fn () => Language::firstOrCreate(['code' => 'en'], ['name' => 'Английский'])->id,
            'title' => fake()->unique()->sentence(3),
            'description' => fake()->sentence(),
            'level' => fake()->randomElement(['A1', 'A2', 'B1']),
            'is_public' => false,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['is_public' => true, 'published_at' => now()]);
    }
}
