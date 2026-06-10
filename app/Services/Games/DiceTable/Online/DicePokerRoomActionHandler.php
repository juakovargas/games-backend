<?php

namespace App\Services\Games\DiceTable\Online;

use App\Contracts\GameRoomActionHandlerInterface;
use App\Models\GameRoom;
use App\Models\GameRoomParticipant;
use App\Models\GameRoomState;
use App\Models\User;
use App\Services\Games\DiceTable\DiceRollService;
use App\Services\Games\DiceTable\PokerDiceEvaluator;
use Illuminate\Validation\ValidationException;

class DicePokerRoomActionHandler implements GameRoomActionHandlerInterface
{
    private const ACTIONS = ['roll', 'lock_dice', 'stand', 'pass_turn', 'leave'];

    public function __construct(
        private readonly DiceRollService $diceRollService,
        private readonly PokerDiceEvaluator $evaluator,
    ) {}

    public function supports(string $gameCode, ?string $gameModeCode): bool
    {
        return $gameCode === 'dice-table' && $gameModeCode === 'dice_poker';
    }

    public function createInitialState(GameRoom $room, array $rules, array $participants): array
    {
        $participantsBySlot = collect($participants)->keyBy(
            fn (GameRoomParticipant $participant): int => (int) $participant->participant_slot,
        );
        $players = [];

        for ($slot = 1; $slot <= (int) $room->max_players; $slot++) {
            $participant = $participantsBySlot->get($slot);
            $players[] = [
                'slot' => $slot,
                'display_name' => $participant?->display_name ?? "Player {$slot}",
                'rounds_won' => 0,
                'last_hand' => null,
                'is_ready' => $participant !== null,
                'is_connected' => $participant !== null,
            ];
        }

        $active = $room->status === GameRoom::STATUS_ACTIVE;

        return [
            'game_code' => 'dice-table',
            'game_mode_code' => 'dice_poker',
            'status' => $active ? 'active' : 'waiting',
            'player_count' => (int) $room->max_players,
            'current_player_slot' => 1,
            'round_index' => 1,
            'turn_index' => 1,
            'roll_index' => 0,
            'max_rolls_for_round' => null,
            'dice' => ['-', '-', '-', '-', '-'],
            'locked_indices' => [],
            'roll_history' => [],
            'players' => $players,
            'round_results' => [],
            'allowed_actions' => $active ? ['roll', 'leave'] : [],
            'last_action' => null,
            'winner_slot' => null,
            'rules' => [
                'rounds' => max(1, (int) ($rules['rounds'] ?? 1)),
                'max_rolls' => max(1, (int) ($rules['max_rolls'] ?? 3)),
                'timer_seconds' => max(0, (int) ($rules['timer_seconds'] ?? 0)),
            ],
        ];
    }

    public function getPublicState(GameRoomState $state, ?User $viewer = null): array
    {
        $publicState = $state->state;
        unset($publicState['internal'], $publicState['private']);

        return $publicState;
    }

    public function getAllowedActions(array $state, ?GameRoomParticipant $participant): array
    {
        if (($state['status'] ?? null) !== 'active') {
            return [];
        }

        if ($participant && (int) ($state['current_player_slot'] ?? 0) !== (int) $participant->participant_slot) {
            return ['leave'];
        }

        if ((int) ($state['roll_index'] ?? 0) === 0) {
            return ['roll', 'leave'];
        }

        $actions = ['lock_dice', 'stand', 'leave'];
        if ((int) $state['roll_index'] < $this->rollLimit($state)) {
            array_unshift($actions, 'roll');
        }

        return $actions;
    }

    public function validateAction(
        GameRoomState $state,
        GameRoomParticipant $participant,
        string $action,
        array $payload,
    ): array {
        $stateData = $state->state;

        if (! in_array($action, self::ACTIONS, true)) {
            throw ValidationException::withMessages([
                'action' => ['The selected action is invalid for Dice Poker.'],
            ]);
        }

        if ($action === 'leave') {
            return $payload;
        }

        if ($state->status !== 'active' || ($stateData['status'] ?? null) !== 'active') {
            throw ValidationException::withMessages([
                'room' => ['Actions can only be submitted to an active room.'],
            ]);
        }

        if ((int) ($stateData['current_player_slot'] ?? 0) !== (int) $participant->participant_slot) {
            throw ValidationException::withMessages([
                'player_slot' => ['It is not this player\'s turn.'],
            ]);
        }

        if (! in_array($action, $this->getAllowedActions($stateData, $participant), true)) {
            throw ValidationException::withMessages([
                'action' => ['This action is not currently allowed.'],
            ]);
        }

        if (in_array($action, ['roll', 'lock_dice'], true)) {
            $lockedIndices = array_values(array_unique(array_map(
                static fn (mixed $index): int => (int) $index,
                $payload['locked_indices'] ?? ($action === 'roll' ? ($stateData['locked_indices'] ?? []) : []),
            )));
            sort($lockedIndices);

            foreach ($lockedIndices as $index) {
                if ($index < 0 || $index > 4) {
                    throw ValidationException::withMessages([
                        'locked_indices' => ['Locked dice indices must be between 0 and 4.'],
                    ]);
                }
            }

            $payload['locked_indices'] = $lockedIndices;
        }

        if ($action === 'roll' && (int) ($stateData['roll_index'] ?? 0) >= $this->rollLimit($stateData)) {
            throw ValidationException::withMessages([
                'action' => ['The roll limit for this turn has been reached.'],
            ]);
        }

        if ($action === 'roll'
            && (int) ($stateData['roll_index'] ?? 0) === 0
            && ($payload['locked_indices'] ?? []) !== []) {
            throw ValidationException::withMessages([
                'locked_indices' => ['Dice cannot be locked before the first roll.'],
            ]);
        }

        if ($action === 'roll' && count($payload['locked_indices'] ?? []) === 5) {
            throw ValidationException::withMessages([
                'locked_indices' => ['At least one die must remain unlocked when rolling.'],
            ]);
        }

        if (in_array($action, ['lock_dice', 'stand', 'pass_turn'], true)
            && (int) ($stateData['roll_index'] ?? 0) < 1) {
            throw ValidationException::withMessages([
                'action' => ['The player must roll before using this action.'],
            ]);
        }

        return $payload;
    }

    public function applyAction(
        GameRoomState $state,
        GameRoomParticipant $participant,
        string $action,
        array $payload,
    ): array {
        return match ($action) {
            'roll' => $this->applyRoll($state->state, $state, $participant, $payload),
            'lock_dice' => $this->applyLockDice($state->state, $participant, $payload),
            'stand', 'pass_turn' => $this->applyStand($state->state, $participant, $action),
            'leave' => $this->applyLeave($state->state, $participant),
        };
    }

    private function applyRoll(
        array $stateData,
        GameRoomState $state,
        GameRoomParticipant $participant,
        array $payload,
    ): array {
        $state->loadMissing('gameSession');
        $participant->loadMissing(['room', 'user']);

        if (! $state->gameSession || ! $participant->user) {
            throw ValidationException::withMessages([
                'session' => ['The online room is not linked to a playable session.'],
            ]);
        }

        $lockedIndices = $payload['locked_indices'] ?? $stateData['locked_indices'] ?? [];
        $unlockedIndices = array_values(array_diff(range(0, 4), $lockedIndices));
        $nextRollIndex = (int) ($stateData['roll_index'] ?? 0) + 1;
        $roll = $this->diceRollService->rollForSession($state->gameSession, $participant->user, [
            'game_mode_code' => 'dice_poker',
            'dice_type' => 'poker',
            'dice_profile_code' => 'poker_faces_a_k_q_j_10_9',
            'dice_count' => count($unlockedIndices),
            'dice_sides' => 6,
            'roll_context' => 'online_turn_roll',
            'roll_index' => $nextRollIndex,
            'turn_index' => $stateData['turn_index'] ?? 1,
            'round_index' => $stateData['round_index'] ?? 1,
            'metadata' => [
                'online_room_uuid' => $participant->room?->uuid,
                'participant_slot' => $participant->participant_slot,
                'locked_indices' => $lockedIndices,
                'client_action_id' => $payload['client_action_id'] ?? data_get($payload, 'metadata.client_action_id'),
            ],
        ]);

        $dice = $stateData['dice'] ?? ['-', '-', '-', '-', '-'];
        foreach ($unlockedIndices as $resultIndex => $diceIndex) {
            $dice[$diceIndex] = $roll->interpreted_results[$resultIndex];
        }

        $evaluation = $this->evaluator->evaluate($dice);
        $stateData['dice'] = array_values($dice);
        $stateData['locked_indices'] = $lockedIndices;
        $stateData['roll_index'] = $nextRollIndex;
        $stateData['roll_history'][] = [
            'player_slot' => (int) $participant->participant_slot,
            'round_index' => (int) ($stateData['round_index'] ?? 1),
            'turn_index' => (int) ($stateData['turn_index'] ?? 1),
            'roll_index' => $nextRollIndex,
            'dice' => array_values($dice),
            'locked_indices' => $lockedIndices,
            'rolled_indices' => $unlockedIndices,
            'hand' => $evaluation,
            'roll_uuid' => $roll->roll_uuid,
            'rolled_at' => $roll->rolled_at?->toISOString(),
        ];
        $stateData['last_action'] = [
            'action' => 'roll',
            'player_slot' => (int) $participant->participant_slot,
            'roll_uuid' => $roll->roll_uuid,
        ];
        $stateData['allowed_actions'] = $this->getAllowedActions($stateData, $participant);

        return $stateData;
    }

    private function applyLockDice(
        array $state,
        GameRoomParticipant $participant,
        array $payload,
    ): array {
        $state['locked_indices'] = $payload['locked_indices'] ?? [];
        $state['last_action'] = [
            'action' => 'lock_dice',
            'player_slot' => (int) $participant->participant_slot,
            'locked_indices' => $state['locked_indices'],
        ];
        $state['allowed_actions'] = $this->getAllowedActions($state, $participant);

        return $state;
    }

    private function applyStand(
        array $state,
        GameRoomParticipant $participant,
        string $action,
    ): array {
        $slot = (int) $participant->participant_slot;
        $hand = [
            ...$this->evaluator->evaluate($state['dice']),
            'dice' => array_values($state['dice']),
            'rolls_used' => (int) $state['roll_index'],
        ];

        foreach ($state['players'] as &$player) {
            if ((int) $player['slot'] === $slot) {
                $player['last_hand'] = $hand;
            }
        }
        unset($player);

        $state['last_action'] = [
            'action' => $action,
            'player_slot' => $slot,
            'hand' => $hand,
        ];

        if ($slot === 1) {
            $state['max_rolls_for_round'] ??= (int) $state['roll_index'];

            return $this->startTurn($state, 2);
        }

        return $this->completeRound($state);
    }

    private function applyLeave(array $state, GameRoomParticipant $participant): array
    {
        foreach ($state['players'] as &$player) {
            if ((int) $player['slot'] === (int) $participant->participant_slot) {
                $player['is_connected'] = false;
                $player['is_ready'] = false;
            }
        }
        unset($player);

        $state['status'] = 'cancelled';
        $state['allowed_actions'] = [];
        $state['last_action'] = [
            'action' => 'leave',
            'player_slot' => (int) $participant->participant_slot,
        ];

        return $state;
    }

    private function startTurn(array $state, int $slot): array
    {
        $state['current_player_slot'] = $slot;
        $state['turn_index'] = (int) $state['turn_index'] + 1;
        $state['roll_index'] = 0;
        $state['dice'] = ['-', '-', '-', '-', '-'];
        $state['locked_indices'] = [];
        $state['allowed_actions'] = ['roll', 'leave'];

        return $state;
    }

    private function completeRound(array $state): array
    {
        $playerOneHand = $state['players'][0]['last_hand'];
        $playerTwoHand = $state['players'][1]['last_hand'];
        $comparison = $this->handScore($playerOneHand['dice']) <=> $this->handScore($playerTwoHand['dice']);
        $roundWinner = $comparison === 0 ? null : ($comparison > 0 ? 1 : 2);

        if ($roundWinner !== null) {
            foreach ($state['players'] as &$player) {
                if ((int) $player['slot'] === $roundWinner) {
                    $player['rounds_won'] = (int) $player['rounds_won'] + 1;
                }
            }
            unset($player);
        }

        $state['round_results'][] = [
            'round_index' => (int) $state['round_index'],
            'winner_slot' => $roundWinner,
            'players' => [
                ['slot' => 1, 'hand' => $playerOneHand],
                ['slot' => 2, 'hand' => $playerTwoHand],
            ],
        ];

        if ((int) $state['round_index'] >= (int) data_get($state, 'rules.rounds', 1)) {
            $state['status'] = 'finished';
            $state['winner_slot'] = $this->matchWinner($state['players']);
            $state['allowed_actions'] = [];

            return $state;
        }

        $state['round_index'] = (int) $state['round_index'] + 1;
        $state['max_rolls_for_round'] = null;
        foreach ($state['players'] as &$player) {
            $player['last_hand'] = null;
        }
        unset($player);

        return $this->startTurn($state, 1);
    }

    private function rollLimit(array $state): int
    {
        return (int) ($state['max_rolls_for_round'] ?? data_get($state, 'rules.max_rolls', 3));
    }

    private function handScore(array $dice): array
    {
        $evaluation = $this->evaluator->evaluate($dice);
        $categories = [
            'high_card' => 1,
            'pair' => 2,
            'two_pair' => 3,
            'three_of_a_kind' => 4,
            'straight' => 5,
            'full_house' => 6,
            'four_of_a_kind' => 7,
            'five_of_a_kind' => 8,
        ];
        $faceValues = ['9' => 1, '10' => 2, 'J' => 3, 'Q' => 4, 'K' => 5, 'A' => 6];
        $groups = [];

        foreach (array_count_values($dice) as $face => $count) {
            $groups[] = [(int) $count, $faceValues[$face] ?? 0];
        }
        usort($groups, static fn (array $a, array $b): int => $b <=> $a);

        return [
            $categories[$evaluation['combination_name']] ?? 0,
            ...array_merge(...$groups),
        ];
    }

    private function matchWinner(array $players): ?int
    {
        $firstWins = (int) $players[0]['rounds_won'];
        $secondWins = (int) $players[1]['rounds_won'];

        return match (true) {
            $firstWins > $secondWins => 1,
            $secondWins > $firstWins => 2,
            default => null,
        };
    }
}
