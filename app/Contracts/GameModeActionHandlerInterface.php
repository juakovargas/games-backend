<?php

namespace App\Contracts;

use App\Models\DiceTableRoom;
use App\Models\DiceTableRoomParticipant;
use App\Models\User;

interface GameModeActionHandlerInterface
{
    public function createInitialState(DiceTableRoom $room, array $rules, array $participants): array;

    public function getPublicState(array $state, ?User $viewer = null): array;

    public function getAllowedActions(array $state, DiceTableRoomParticipant $participant): array;

    public function validateAction(
        array $state,
        DiceTableRoomParticipant $participant,
        string $action,
        array $payload,
    ): array;

    public function applyAction(
        array $state,
        DiceTableRoomParticipant $participant,
        string $action,
        array $payload,
    ): array;
}
