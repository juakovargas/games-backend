<?php

namespace Database\Factories;

use App\Models\GameEvent;
use App\Models\GameParticipant;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GameEvent>
 */
class GameEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'game_session_id' => GameSession::factory(),
            'game_participant_id' => GameParticipant::factory(),
            'user_id' => User::factory(),
            'event_type' => 'system',
            'event_name' => 'created',
            'payload' => null,
            'occurred_at' => now(),
        ];
    }
}
