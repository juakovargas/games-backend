<?php

namespace App\Services\Games\DiceTable;

use App\Models\DiceRoll;
use App\Models\Game;
use App\Models\GameEvent;
use App\Models\GameParticipant;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class DiceRollService
{
    public function __construct(
        private readonly PokerDiceEvaluator $evaluator,
    ) {}

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function roll(GameSession $session, User $user, array $data = []): DiceRoll
    {
        return $this->rollForSession($session, $user, [
            ...$data,
            'game_mode_code' => $data['game_mode_code'] ?? $session->mode?->code ?? 'dice_poker',
            'dice_type' => $data['dice_type'] ?? 'poker',
            'sides' => $data['dice_sides'] ?? $data['sides'] ?? 6,
            'dice_count' => $data['dice_count'] ?? 5,
            'roll_context' => $data['roll_context'] ?? 'turn_roll',
        ]);
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function rollForSession(GameSession $session, User $user, array $data = []): DiceRoll
    {
        $session->loadMissing(['game', 'mode']);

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
            $rollIndex = $data['roll_index'] ?? (((int) $session->diceRolls()->max('roll_index')) + 1);
            $gameModeCode = $this->resolveGameModeCode($data, $generated, $session, $session->game);
            $isFreeRoll = $this->resolveIsFreeRoll($data, false, $gameModeCode);

            $roll = DiceRoll::query()->create([
                ...($this->diceRollsHaveGameId() ? ['game_id' => $session->game_id] : []),
                ...$this->optionalDiceRollAttributes([
                    'game_mode_code' => $gameModeCode,
                    'dice_profile_code' => $this->resolveDiceProfileCode($data, $generated),
                    'roll_context' => $this->resolveRollContext($data, $isFreeRoll, 'session_roll'),
                    'turn_index' => $data['turn_index'] ?? null,
                    'round_index' => $data['round_index'] ?? null,
                    'is_free_roll' => $isFreeRoll,
                ]),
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
                'metadata' => $this->buildMetadata($data, $evaluation),
            ]);

            GameEvent::query()->create([
                'game_session_id' => $session->id,
                'game_participant_id' => $participant->id,
                'user_id' => $user->id,
                'event_type' => 'dice_roll',
                'event_name' => 'session_dice_roll_created',
                'payload' => [
                    'roll_uuid' => $roll->roll_uuid,
                    'roll_index' => $roll->roll_index,
                    'result' => $roll->result,
                    'interpreted_results' => $roll->interpreted_results,
                    'normalized_result' => $roll->normalized_result,
                    'combination_name' => $roll->combination_name,
                    'game_mode_code' => $roll->game_mode_code,
                    'dice_profile_code' => $roll->dice_profile_code,
                    'roll_context' => $roll->roll_context,
                    'is_free_roll' => $roll->is_free_roll,
                ],
                'occurred_at' => $roll->rolled_at,
            ]);

            $session->forceFill(['last_activity_at' => now()])->save();

            return $roll;
        });
    }

    public function rollStandalone(User $user, array $data = [], ?Game $game = null): DiceRoll
    {
        return DB::transaction(function () use ($user, $data, $game): DiceRoll {
            $generated = $this->generate($data);
            $serverSeed = bin2hex(random_bytes(16));
            $session = $this->diceRollsHaveGameId() ? null : $this->standaloneSessionFor($user, $game);
            $session?->loadMissing(['game', 'mode']);
            $rollIndex = $data['roll_index'] ?? ($session ? ((int) $session->diceRolls()->max('roll_index')) + 1 : null);
            $gameModeCode = $this->resolveGameModeCode($data, $generated, $session, $game);
            $isFreeRoll = $this->resolveIsFreeRoll($data, true, $gameModeCode);

            $roll = DiceRoll::query()->create([
                ...($this->diceRollsHaveGameId() ? ['game_id' => $game?->id] : []),
                ...$this->optionalDiceRollAttributes([
                    'game_mode_code' => $gameModeCode,
                    'dice_profile_code' => $this->resolveDiceProfileCode($data, $generated),
                    'roll_context' => $this->resolveRollContext($data, $isFreeRoll, 'free_roll'),
                    'turn_index' => $data['turn_index'] ?? null,
                    'round_index' => $data['round_index'] ?? null,
                    'is_free_roll' => $isFreeRoll,
                ]),
                'game_session_id' => $session?->id,
                'game_participant_id' => null,
                'user_id' => $user->id,
                'dice_count' => $generated['dice_count'],
                'dice_sides' => $generated['sides'],
                'dice_type' => $generated['dice_type'],
                'result' => $generated['results'],
                'interpreted_results' => $generated['interpreted_results'],
                'normalized_result' => $generated['evaluation']['normalized_result'],
                'combination_name' => $generated['evaluation']['combination_name'],
                'roll_index' => $rollIndex,
                'client_seed' => $data['client_seed'] ?? null,
                'server_seed' => $serverSeed,
                'server_hash' => hash('sha256', $serverSeed),
                'rolled_at' => now(),
                'metadata' => $this->buildMetadata($data, $generated['evaluation'], [
                    'persisted' => true,
                    'standalone' => true,
                ]),
            ]);

            if ($session) {
                GameEvent::query()->create([
                    'game_session_id' => $session->id,
                    'game_participant_id' => null,
                    'user_id' => $user->id,
                    'event_type' => 'dice_roll',
                    'event_name' => 'standalone_dice_roll_created',
                    'payload' => [
                        'roll_uuid' => $roll->roll_uuid,
                        'roll_index' => $roll->roll_index,
                        'result' => $roll->result,
                        'interpreted_results' => $roll->interpreted_results,
                        'normalized_result' => $roll->normalized_result,
                        'combination_name' => $roll->combination_name,
                        'game_mode_code' => $roll->game_mode_code,
                        'dice_profile_code' => $roll->dice_profile_code,
                        'roll_context' => $roll->roll_context,
                        'is_free_roll' => $roll->is_free_roll,
                    ],
                    'occurred_at' => $roll->rolled_at,
                ]);

                $session->forceFill(['last_activity_at' => now()])->save();
            }

            return $roll;
        });
    }

    private function generate(array $data): array
    {
        $diceType = DiceProfileCatalog::inferDiceType($data['dice_type'] ?? null, $data['dice_profile_code'] ?? null);
        $diceCount = (int) ($data['dice_count'] ?? match ($diceType) {
            DiceProfileCatalog::TYPE_POKER => 5,
            DiceProfileCatalog::TYPE_FATE => 4,
            default => 1,
        });
        $sides = (int) ($data['dice_sides'] ?? $data['sides'] ?? match ($diceType) {
            DiceProfileCatalog::TYPE_FATE => DiceProfileCatalog::FATE_SIDES,
            default => 6,
        });

        if ($diceType === DiceProfileCatalog::TYPE_POKER) {
            $sides = 6;
        } elseif ($diceType === DiceProfileCatalog::TYPE_FATE) {
            $sides = DiceProfileCatalog::FATE_SIDES;
        }

        $result = [];

        for ($i = 0; $i < $diceCount; $i++) {
            $result[] = $diceType === DiceProfileCatalog::TYPE_FATE
                ? random_int(-1, 1)
                : random_int(1, $sides);
        }

        $interpretedResults = array_map(static fn (int $value): string => (string) $value, $result);
        $total = array_sum($result);
        $evaluation = [
            'normalized_result' => implode(',', $result),
            'combination_name' => null,
            'counts' => array_count_values($result),
            'total' => $total,
            'readable_summary' => "Total {$total}",
        ];

        if ($diceType === DiceProfileCatalog::TYPE_POKER) {
            $interpretedResults = $this->evaluator->interpretNumericResults($result);
            $evaluation = $this->evaluator->evaluate($interpretedResults);
        } elseif ($diceType === DiceProfileCatalog::TYPE_FATE) {
            $interpretedResults = array_map(
                static fn (int $value): string => DiceProfileCatalog::fateSymbolForValue($value),
                $result,
            );
            $evaluation = [
                'normalized_result' => implode(',', $interpretedResults),
                'combination_name' => null,
                'counts' => array_count_values($result),
                'total' => $total,
                'readable_summary' => 'Fate total '.DiceProfileCatalog::formatSignedTotal($total),
            ];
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

    private function resolveGameModeCode(array $data, array $generated, ?GameSession $session, ?Game $game): ?string
    {
        if (filled($data['game_mode_code'] ?? null)) {
            return $data['game_mode_code'];
        }

        if (filled($session?->mode?->code)) {
            return $session->mode->code;
        }

        $gameCode = $game?->code ?? $session?->game?->code;

        if (
            (array_key_exists('is_free_roll', $data) && filter_var($data['is_free_roll'], FILTER_VALIDATE_BOOLEAN))
            || ($data['roll_context'] ?? null) === 'free_roll'
        ) {
            return 'free_roll';
        }

        if ($gameCode === 'dice-table' && $generated['dice_type'] === 'poker' && filled($generated['evaluation']['combination_name'] ?? null)) {
            return 'dice_poker';
        }

        if ($session === null) {
            return 'free_roll';
        }

        return null;
    }

    private function resolveDiceProfileCode(array $data, array $generated): string
    {
        if (filled($data['dice_profile_code'] ?? null)) {
            return $data['dice_profile_code'];
        }

        if ($generated['dice_type'] === 'poker') {
            return 'poker_faces_a_k_q_j_10_9';
        }

        if ($generated['dice_type'] === DiceProfileCatalog::TYPE_FATE) {
            return DiceProfileCatalog::FATE_PROFILE;
        }

        return "standard_d{$generated['sides']}";
    }

    private function resolveRollContext(array $data, bool $isFreeRoll, string $default): string
    {
        if (filled($data['roll_context'] ?? null)) {
            return $data['roll_context'];
        }

        return $isFreeRoll ? 'free_roll' : $default;
    }

    private function resolveIsFreeRoll(array $data, bool $default, ?string $gameModeCode): bool
    {
        if (array_key_exists('is_free_roll', $data)) {
            return filter_var($data['is_free_roll'], FILTER_VALIDATE_BOOLEAN);
        }

        if (($data['roll_context'] ?? null) === 'free_roll' || $gameModeCode === 'free_roll') {
            return true;
        }

        return $default;
    }

    private function buildMetadata(array $data, array $evaluation, array $extra = []): array
    {
        return [
            'client_metadata' => $data['metadata'] ?? null,
            'evaluation' => $evaluation,
            ...$extra,
        ];
    }

    private function optionalDiceRollAttributes(array $attributes): array
    {
        return collect($attributes)
            ->filter(fn (mixed $value, string $column): bool => $this->diceRollsHaveColumn($column))
            ->all();
    }

    private function diceRollsHaveColumn(string $column): bool
    {
        static $cache = [];

        return $cache[$column] ??= Schema::hasColumn('dice_rolls', $column);
    }

    private function diceRollsHaveGameId(): bool
    {
        return $this->diceRollsHaveColumn('game_id');
    }

    private function standaloneSessionFor(User $user, ?Game $game): GameSession
    {
        $game ??= $user->currentGame()->first()
            ?? Game::query()->where('is_active', true)->orderBy('name')->first();

        if (! $game) {
            throw ValidationException::withMessages([
                'game' => ['A game is required to persist standalone dice rolls before the dice_rolls.game_id migration is applied.'],
            ]);
        }

        $session = GameSession::query()
            ->where('game_id', $game->id)
            ->where('created_by_user_id', $user->id)
            ->where('status', GameSession::STATUS_ACTIVE)
            ->where('metadata->standalone_rolls', true)
            ->latest('last_activity_at')
            ->first();

        if ($session) {
            return $session;
        }

        return GameSession::query()->create([
            'game_id' => $game->id,
            'game_mode_id' => null,
            'status' => GameSession::STATUS_ACTIVE,
            'created_by_user_id' => $user->id,
            'started_at' => now(),
            'last_activity_at' => now(),
            'metadata' => [
                'standalone_rolls' => true,
                'source' => 'generic_dice_roll_endpoint',
            ],
        ]);
    }
}
