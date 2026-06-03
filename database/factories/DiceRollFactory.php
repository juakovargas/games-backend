<?php

namespace Database\Factories;

use App\Models\DiceRoll;
use App\Models\GameParticipant;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DiceRoll>
 */
class DiceRollFactory extends Factory
{
    public function definition(): array
    {
        $result = fake()->randomElements([1, 2, 3, 4, 5, 6], 5, true);

        return [
            'game_session_id' => GameSession::factory(),
            'game_participant_id' => GameParticipant::factory(),
            'user_id' => User::factory(),
            'roll_uuid' => (string) Str::uuid(),
            'game_mode_code' => 'dice_poker',
            'dice_count' => 5,
            'dice_sides' => 6,
            'dice_type' => 'poker',
            'dice_profile_code' => 'poker_faces_a_k_q_j_10_9',
            'roll_context' => 'turn_roll',
            'result' => $result,
            'interpreted_results' => array_map(
                static fn (int $value): string => [1 => '9', 2 => '10', 3 => 'J', 4 => 'Q', 5 => 'K', 6 => 'A'][$value],
                $result,
            ),
            'normalized_result' => implode(',', $result),
            'combination_name' => 'unknown',
            'roll_index' => 1,
            'turn_index' => null,
            'round_index' => null,
            'is_free_roll' => false,
            'client_seed' => null,
            'server_seed' => Str::random(32),
            'server_hash' => hash('sha256', Str::random(32)),
            'rolled_at' => now(),
            'metadata' => null,
        ];
    }
}
