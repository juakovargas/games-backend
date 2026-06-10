<?php

namespace App\Contracts;

use App\Models\GameRoom;
use App\Models\GameRoomParticipant;
use App\Models\GameRoomState;
use App\Models\User;

interface GameRoomActionHandlerInterface
{
    public function supports(string $gameCode, ?string $gameModeCode): bool;

    public function createInitialState(GameRoom $room, array $rules, array $participants): array;

    public function getPublicState(GameRoomState $state, ?User $viewer = null): array;

    public function getAllowedActions(array $state, ?GameRoomParticipant $participant): array;

    public function validateAction(
        GameRoomState $state,
        GameRoomParticipant $participant,
        string $action,
        array $payload,
    ): array;

    public function applyAction(
        GameRoomState $state,
        GameRoomParticipant $participant,
        string $action,
        array $payload,
    ): array;
}
