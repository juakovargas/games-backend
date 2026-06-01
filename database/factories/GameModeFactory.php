<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\GameMode;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GameMode>
 */
class GameModeFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'game_id' => Game::factory(),
            'code' => Str::slug($name),
            'name' => Str::title($name),
            'description' => fake()->sentence(),
            'min_players' => 1,
            'max_players' => fake()->numberBetween(1, 8),
            'is_active' => true,
            'settings' => null,
        ];
    }
}
