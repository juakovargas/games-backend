<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\GameMode;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GameSession>
 */
class GameSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'game_id' => Game::factory(),
            'game_mode_id' => GameMode::factory(),
            'status' => GameSession::STATUS_PENDING,
            'created_by_user_id' => User::factory(),
            'winner_user_id' => null,
            'started_at' => null,
            'finished_at' => null,
            'last_activity_at' => now(),
            'settings' => null,
            'result_summary' => null,
            'metadata' => null,
        ];
    }
}
