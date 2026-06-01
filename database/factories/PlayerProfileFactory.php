<?php

namespace Database\Factories;

use App\Models\PlayerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlayerProfile>
 */
class PlayerProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'display_name' => fake()->userName(),
            'avatar_url' => null,
            'country' => fake()->countryCode(),
            'language' => 'en',
            'total_games_played' => 0,
            'total_games_won' => 0,
            'total_games_lost' => 0,
            'total_games_drawn' => 0,
            'metadata' => null,
        ];
    }
}
