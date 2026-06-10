<?php

namespace App\Services\GameRooms;

use App\Models\GameRoom;
use App\Models\GameRoomState;
use App\Models\GameSession;
use App\Models\User;

class GameRoomStateService
{
    public function __construct(
        private readonly GameRoomActionHandlerRegistry $handlers,
    ) {}

    public function createInitialState(GameRoom $room, GameSession $session): GameRoomState
    {
        $room->loadMissing('participants');
        $handler = $this->handlers->for($room->game_code, $room->game_mode_code);
        $stateData = $handler->createInitialState($room, $room->rules ?? [], $room->participants->all());

        $state = GameRoomState::query()->create([
            'room_id' => $room->id,
            'game_session_id' => $session->id,
            'game_id' => $room->game_id,
            'game_mode_id' => $room->game_mode_id,
            'game_code' => $room->game_code,
            'game_mode_code' => $room->game_mode_code,
            'status' => $stateData['status'],
            'version' => 1,
            'current_participant_slot' => $stateData['current_player_slot'] ?? null,
            'round_index' => $stateData['round_index'] ?? 1,
            'turn_index' => $stateData['turn_index'] ?? 1,
            'action_index' => 0,
            'state' => $stateData,
            'allowed_actions' => $stateData['allowed_actions'] ?? [],
            'winner_participant_slot' => $stateData['winner_slot'] ?? null,
            'metadata' => ['state_owner' => 'backend'],
        ]);

        $state->forceFill(['public_state' => $handler->getPublicState($state)])->save();

        return $state->refresh();
    }

    public function activate(GameRoomState $state): GameRoomState
    {
        $state->loadMissing('room.participants');
        $handler = $this->handlers->for($state->game_code, $state->game_mode_code);
        $nextState = $handler->createInitialState(
            $state->room,
            $state->room->rules ?? [],
            $state->room->participants->all(),
        );
        $nextState['status'] = 'active';
        $nextState['allowed_actions'] = ['roll', 'leave'];

        $state->forceFill([
            'status' => 'active',
            'version' => (int) $state->version + 1,
            'current_participant_slot' => 1,
            'round_index' => 1,
            'turn_index' => 1,
            'action_index' => 0,
            'state' => $nextState,
            'allowed_actions' => $nextState['allowed_actions'],
            'started_at' => $state->started_at ?? now(),
        ]);
        $state->public_state = $handler->getPublicState($state);
        $state->save();

        return $state->refresh();
    }

    public function publicState(GameRoomState $state, ?User $viewer = null): array
    {
        return $this->handlers
            ->for($state->game_code, $state->game_mode_code)
            ->getPublicState($state, $viewer);
    }

    public function responseData(GameRoomState $state, ?User $viewer = null): array
    {
        $state->loadMissing(['room', 'gameSession']);

        return [
            'room_uuid' => $state->room?->uuid,
            'room_code' => $state->room?->room_code,
            'session_uuid' => $state->gameSession?->uuid,
            'state_uuid' => $state->uuid,
            'status' => $state->status,
            'version' => (int) $state->version,
            'server_time' => now()->toISOString(),
            'state' => $this->publicState($state, $viewer),
        ];
    }
}
