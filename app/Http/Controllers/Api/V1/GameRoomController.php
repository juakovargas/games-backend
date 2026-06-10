<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateGameRoomRequest;
use App\Http\Requests\Api\V1\JoinGameRoomRequest;
use App\Http\Requests\Api\V1\LeaveGameRoomRequest;
use App\Http\Requests\Api\V1\SubmitGameRoomActionRequest;
use App\Models\GameRoomParticipant;
use App\Models\GameRoomState;
use App\Services\GameRooms\GameRoomActionService;
use App\Services\GameRooms\GameRoomParticipantService;
use App\Services\GameRooms\GameRoomService;
use App\Services\GameRooms\GameRoomStateService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class GameRoomController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly GameRoomService $rooms,
        private readonly GameRoomParticipantService $participants,
        private readonly GameRoomStateService $states,
        private readonly GameRoomActionService $actions,
    ) {}

    public function store(CreateGameRoomRequest $request): JsonResponse
    {
        $result = $this->rooms->create($request->user(), $request->validated());
        $state = $result['state']->load(['room', 'gameSession']);

        return $this->success([
            ...$this->states->responseData($state, $request->user()),
            'player_slot' => (int) $result['host']->participant_slot,
        ], 'Room created.', 201);
    }

    public function join(string $roomCode, JoinGameRoomRequest $request): JsonResponse
    {
        $room = $this->rooms->findByCode($roomCode);
        $data = $request->validated();
        $result = $this->rooms->join(
            $room,
            $request->user(),
            $data['display_name'] ?? null,
            $data['metadata'] ?? [],
        );
        $state = $result['state']->load(['room', 'gameSession']);

        return $this->success([
            ...$this->states->responseData($state, $request->user()),
            'player_slot' => (int) $result['participant']->participant_slot,
        ], 'Room joined.');
    }

    public function state(string $roomUuid, Request $request): JsonResponse
    {
        return $this->stateResponse($this->findByRoomUuid($roomUuid), $request);
    }

    public function stateBySession(string $sessionUuid, Request $request): JsonResponse
    {
        return $this->stateResponse($this->findBySessionUuid($sessionUuid), $request);
    }

    public function action(
        string $roomUuid,
        SubmitGameRoomActionRequest $request,
    ): JsonResponse {
        return $this->actionResponse($this->findByRoomUuid($roomUuid), $request);
    }

    public function actionBySession(
        string $sessionUuid,
        SubmitGameRoomActionRequest $request,
    ): JsonResponse {
        return $this->actionResponse($this->findBySessionUuid($sessionUuid), $request);
    }

    public function leave(string $roomUuid, LeaveGameRoomRequest $request): JsonResponse
    {
        return $this->leaveResponse($this->findByRoomUuid($roomUuid), $request);
    }

    public function leaveBySession(
        string $sessionUuid,
        LeaveGameRoomRequest $request,
    ): JsonResponse {
        return $this->leaveResponse($this->findBySessionUuid($sessionUuid), $request);
    }

    private function stateResponse(GameRoomState $state, Request $request): JsonResponse
    {
        $this->participants->findForUser($state->room, $request->user());

        return $this->success($this->states->responseData($state, $request->user()));
    }

    private function actionResponse(
        GameRoomState $state,
        SubmitGameRoomActionRequest $request,
    ): JsonResponse {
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

    private function leaveResponse(
        GameRoomState $state,
        LeaveGameRoomRequest $request,
    ): JsonResponse {
        $participant = $this->participants->findForUser($state->room, $request->user());
        $data = $request->validated();
        $this->ensurePlayerSlot($participant, (int) $data['player_slot']);
        $result = $this->actions->submit(
            $state,
            $participant,
            $request->user(),
            'leave',
            [
                ...$data,
                'action' => 'leave',
            ],
        );

        return $this->success([
            ...$result['response'],
            'action_uuid' => $result['action']->uuid,
            'idempotent_replay' => $result['idempotent_replay'],
        ], 'Left room.');
    }

    private function findByRoomUuid(string $uuid): GameRoomState
    {
        return GameRoomState::query()
            ->whereHas('room', fn ($query) => $query->where('uuid', $uuid))
            ->with(['room', 'gameSession'])
            ->latest('id')
            ->firstOrFail();
    }

    private function findBySessionUuid(string $uuid): GameRoomState
    {
        return GameRoomState::query()
            ->where('uuid', $uuid)
            ->orWhereHas('gameSession', fn ($query) => $query->where('uuid', $uuid))
            ->with(['room', 'gameSession'])
            ->latest('id')
            ->firstOrFail();
    }

    private function ensurePlayerSlot(GameRoomParticipant $participant, int $requestedSlot): void
    {
        if ((int) $participant->participant_slot !== $requestedSlot) {
            throw ValidationException::withMessages([
                'player_slot' => ['The player slot does not belong to the authenticated user.'],
            ]);
        }
    }
}
