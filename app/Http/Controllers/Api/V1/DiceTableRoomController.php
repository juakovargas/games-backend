<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateDiceTableRoomRequest;
use App\Http\Requests\Api\V1\JoinDiceTableRoomRequest;
use App\Http\Requests\Api\V1\LeaveDiceTableSessionRequest;
use App\Http\Requests\Api\V1\SubmitDiceTableSessionActionRequest;
use App\Models\DiceTableRoomParticipant;
use App\Models\DiceTableSessionState;
use App\Services\DiceTable\RoomParticipantService;
use App\Services\DiceTable\RoomService;
use App\Services\DiceTable\SessionActionService;
use App\Services\DiceTable\TurnBasedSessionStateService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DiceTableRoomController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly RoomService $rooms,
        private readonly RoomParticipantService $participants,
        private readonly TurnBasedSessionStateService $sessionStates,
        private readonly SessionActionService $actions,
    ) {}

    public function store(CreateDiceTableRoomRequest $request): JsonResponse
    {
        $result = $this->rooms->create($request->user(), $request->validated());
        $state = $result['sessionState']->load(['room', 'gameSession']);

        return $this->success([
            'room_uuid' => $result['room']->uuid,
            'room_code' => $result['room']->room_code,
            'session_uuid' => $result['gameSession']->uuid,
            'state_uuid' => $state->uuid,
            'player_slot' => (int) $result['host']->player_slot,
            'status' => $state->status,
            'version' => (int) $state->version,
            'state' => $this->sessionStates->publicState($state, $request->user()),
        ], 'Room created.', 201);
    }

    public function join(string $roomCode, JoinDiceTableRoomRequest $request): JsonResponse
    {
        $room = $this->rooms->findByCode($roomCode);
        $data = $request->validated();
        $result = $this->rooms->join(
            $room,
            $request->user(),
            $data['display_name'] ?? null,
            $data['metadata'] ?? [],
        );
        $state = $result['sessionState']->load(['room', 'gameSession']);

        return $this->success([
            ...$this->sessionStates->responseData($state, $request->user()),
            'player_slot' => (int) $result['participant']->player_slot,
        ], 'Room joined.');
    }

    public function state(string $sessionUuid, Request $request): JsonResponse
    {
        $state = $this->findState($sessionUuid);
        $this->participants->findForUser($state->room, $request->user());

        return $this->success($this->sessionStates->responseData($state, $request->user()));
    }

    public function action(
        string $sessionUuid,
        SubmitDiceTableSessionActionRequest $request,
    ): JsonResponse {
        $state = $this->findState($sessionUuid);
        $participant = $this->participants->findForUser($state->room, $request->user());
        $data = $request->validated();
        $this->ensurePlayerSlot($participant, (int) $data['player_slot']);

        $result = $this->actions->submit(
            $state,
            $participant,
            $request->user(),
            $data['action'],
            $data,
        );

        return $this->success([
            ...$result['response'],
            'action_uuid' => $result['action']->uuid,
            'idempotent_replay' => $result['idempotent_replay'],
        ], $result['idempotent_replay'] ? 'Action already processed.' : 'Action accepted.');
    }

    public function leave(
        string $sessionUuid,
        LeaveDiceTableSessionRequest $request,
    ): JsonResponse {
        $state = $this->findState($sessionUuid);
        $participant = $this->participants->findForUser($state->room, $request->user());
        $data = $request->validated();
        $this->ensurePlayerSlot($participant, (int) $data['player_slot']);

        $result = $this->actions->submit(
            $state,
            $participant,
            $request->user(),
            'leave',
            [
                'action' => 'leave',
                'player_slot' => $data['player_slot'],
                'metadata' => $data['metadata'] ?? [],
            ],
        );

        return $this->success([
            ...$result['response'],
            'action_uuid' => $result['action']->uuid,
            'idempotent_replay' => $result['idempotent_replay'],
        ], 'Left room.');
    }

    private function findState(string $uuid): DiceTableSessionState
    {
        return DiceTableSessionState::query()
            ->where('uuid', $uuid)
            ->orWhereHas('gameSession', fn ($query) => $query->where('uuid', $uuid))
            ->with(['room', 'gameSession'])
            ->firstOrFail();
    }

    private function ensurePlayerSlot(
        DiceTableRoomParticipant $participant,
        int $requestedSlot,
    ): void {
        if ((int) $participant->player_slot !== $requestedSlot) {
            throw ValidationException::withMessages([
                'player_slot' => ['The player slot does not belong to the authenticated user.'],
            ]);
        }
    }
}
