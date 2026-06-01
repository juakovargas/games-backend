<?php

namespace Database\Factories;

use App\Models\GameParticipant;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GameParticipant>
 */
class GameParticipantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'game_session_id' => GameSession::factory(),
            'user_id' => User::factory(),
            'guest_name' => null,
            'player_number' => 1,
            'status' => GameParticipant::STATUS_JOINED,
            'score' => 0,
            'joined_at' => now(),
            'left_at' => null,
            'metadata' => null,
        ];
    }
}
