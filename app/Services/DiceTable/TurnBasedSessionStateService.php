<?php

namespace App\Services\DiceTable;

use App\Models\DiceTableRoom;
use App\Models\DiceTableSessionState;
use App\Models\GameSession;
use App\Models\User;
use App\Services\Games\Online\GameModeActionHandlerRegistry;

class TurnBasedSessionStateService
{
    public function __construct(
        private readonly GameModeActionHandlerRegistry $handlers,
    ) {}

    public function create(DiceTableRoom $room, GameSession $gameSession): DiceTableSessionState
    {
        $room->loadMissing('participants');
        $handler = $this->handlers->for($room->game_mode_code);
        $state = $handler->createInitialState($room, $room->rules ?? [], $room->participants->all());

        return DiceTableSessionState::query()->create([
            'room_id' => $room->id,
            'game_session_id' => $gameSession->id,
            'game_id' => $room->game_id,
            'game_mode_id' => $room->game_mode_id,
            'game_code' => $room->game_code,
            'game_mode_code' => $room->game_mode_code,
            'status' => $state['status'],
            'version' => 1,
            'current_player_slot' => $state['current_player_slot'],
            'round_index' => $state['round_index'],
            'turn_index' => $state['turn_index'],
            'roll_index' => $state['roll_index'],
            'state' => $state,
            'public_state' => $handler->getPublicState($state),
            'allowed_actions' => $state['allowed_actions'],
            'winner_slot' => $state['winner_slot'],
            'metadata' => ['state_owner' => 'backend'],
        ]);
    }

    public function activate(DiceTableSessionState $sessionState): DiceTableSessionState
    {
        $sessionState->loadMissing('room.participants');
        $handler = $this->handlers->for($sessionState->game_mode_code);
        $state = $handler->createInitialState(
            $sessionState->room,
            $sessionState->room->rules ?? [],
            $sessionState->room->participants->all(),
        );
        $state['status'] = 'active';
        $state['allowed_actions'] = ['roll', 'leave'];

        $sessionState->forceFill([
            'status' => 'active',
            'version' => (int) $sessionState->version + 1,
            'current_player_slot' => 1,
            'round_index' => 1,
            'turn_index' => 1,
            'roll_index' => 0,
            'state' => $state,
            'public_state' => $handler->getPublicState($state),
            'allowed_actions' => $state['allowed_actions'],
            'started_at' => $sessionState->started_at ?? now(),
        ])->save();

        return $sessionState->refresh();
    }

    public function publicState(DiceTableSessionState $sessionState, ?User $viewer = null): array
    {
        return $this->handlers
            ->for($sessionState->game_mode_code)
            ->getPublicState($sessionState->state, $viewer);
    }

    public function responseData(DiceTableSessionState $sessionState, ?User $viewer = null): array
    {
        return [
            'room_uuid' => $sessionState->room?->uuid,
            'room_code' => $sessionState->room?->room_code,
            'session_uuid' => $sessionState->gameSession?->uuid,
            'state_uuid' => $sessionState->uuid,
            'status' => $sessionState->status,
            'version' => (int) $sessionState->version,
            'server_time' => now()->toISOString(),
            'state' => $this->publicState($sessionState, $viewer),
        ];
    }
}
