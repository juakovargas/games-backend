<?php

namespace App\Services\Games\DiceTable;

use App\Models\DiceRoll;
use App\Models\GameEvent;
use App\Models\GameParticipant;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DiceRollService
{
    public function __construct(
        private readonly PokerDiceEvaluator $evaluator,
    ) {
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function roll(GameSession $session, User $user, array $data = []): DiceRoll
    {
        return $this->rollForSession($session, $user, [
            ...$data,
            'dice_type' => 'poker',
            'sides' => 6,
            'dice_count' => $data['dice_count'] ?? 5,
        ]);
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function rollForSession(GameSession $session, User $user, array $data = []): DiceRoll
    {
        if (! in_array($session->status, [GameSession::STATUS_WAITING, GameSession::STATUS_ACTIVE], true)) {
            throw ValidationException::withMessages([
                'session' => ['Dice can only be rolled in waiting or active sessions.'],
            ]);
        }

        $participant = $session->participants()
            ->where('user_id', $user->id)
            ->whereNotIn('status', [
                GameParticipant::STATUS_LEFT,
                GameParticipant::STATUS_DISCONNECTED,
            ])
            ->first();

        if (! $participant) {
            throw new AuthorizationException('You are not a participant in this session.');
        }

        return DB::transaction(function () use ($session, $user, $participant, $data): DiceRoll {
            $generated = $this->generate($data);
            $evaluation = $generated['evaluation'];
            $serverSeed = bin2hex(random_bytes(16));
            $rollIndex = ((int) $session->diceRolls()->max('roll_index')) + 1;

            $roll = DiceRoll::query()->create([
                'game_session_id' => $session->id,
                'game_participant_id' => $participant->id,
                'user_id' => $user->id,
                'dice_count' => $generated['dice_count'],
                'dice_sides' => $generated['sides'],
                'dice_type' => $generated['dice_type'],
                'result' => $generated['results'],
                'interpreted_results' => $generated['interpreted_results'],
                'normalized_result' => $evaluation['normalized_result'],
                'combination_name' => $evaluation['combination_name'],
                'roll_index' => $rollIndex,
                'client_seed' => $data['client_seed'] ?? null,
                'server_seed' => $serverSeed,
                'server_hash' => hash('sha256', $serverSeed),
                'rolled_at' => now(),
                'metadata' => [
                    'client_metadata' => $data['metadata'] ?? null,
                    'evaluation' => $evaluation,
                ],
            ]);

            GameEvent::query()->create([
                'game_session_id' => $session->id,
                'game_participant_id' => $participant->id,
                'user_id' => $user->id,
                'event_type' => 'dice_roll',
                'event_name' => 'dice_roll_recorded',
                'payload' => [
                    'roll_uuid' => $roll->roll_uuid,
                    'roll_index' => $roll->roll_index,
                    'result' => $roll->result,
                    'interpreted_results' => $roll->interpreted_results,
                    'normalized_result' => $roll->normalized_result,
                    'combination_name' => $roll->combination_name,
                ],
                'occurred_at' => $roll->rolled_at,
            ]);

            $session->forceFill(['last_activity_at' => now()])->save();

            return $roll;
        });
    }

    public function rollStandalone(User $user, array $data = []): array
    {
        $generated = $this->generate($data);
        $serverSeed = bin2hex(random_bytes(16));

        return [
            'roll_uuid' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $user->id,
            'dice_count' => $generated['dice_count'],
            'sides' => $generated['sides'],
            'dice_type' => $generated['dice_type'],
            'result' => $generated['results'],
            'interpreted_results' => $generated['interpreted_results'],
            'normalized_result' => $generated['evaluation']['normalized_result'],
            'combination_name' => $generated['evaluation']['combination_name'],
            'client_seed' => $data['client_seed'] ?? null,
            'server_hash' => hash('sha256', $serverSeed),
            'rolled_at' => now()->toISOString(),
            'metadata' => [
                'client_metadata' => $data['metadata'] ?? null,
                'evaluation' => $generated['evaluation'],
                'persisted' => false,
            ],
        ];
    }

    private function generate(array $data): array
    {
        $diceType = $data['dice_type'] ?? 'standard';
        $diceCount = (int) ($data['dice_count'] ?? ($diceType === 'poker' ? 5 : 1));
        $sides = (int) ($data['sides'] ?? 6);

        if ($diceType === 'poker') {
            $sides = 6;
        }

        $result = [];

        for ($i = 0; $i < $diceCount; $i++) {
            $result[] = random_int(1, $sides);
        }

        $interpretedResults = null;
        $evaluation = [
            'normalized_result' => implode(',', $result),
            'combination_name' => null,
            'counts' => array_count_values($result),
            'readable_summary' => implode(', ', $result),
        ];

        if ($diceType === 'poker') {
            $interpretedResults = $this->evaluator->interpretNumericResults($result);
            $evaluation = $this->evaluator->evaluate($interpretedResults);
        }

        return [
            'dice_count' => $diceCount,
            'sides' => $sides,
            'dice_type' => $diceType,
            'results' => $result,
            'interpreted_results' => $interpretedResults,
            'evaluation' => $evaluation,
        ];
    }
}
