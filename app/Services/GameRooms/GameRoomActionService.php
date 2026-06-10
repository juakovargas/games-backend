<?php

namespace App\Services\GameRooms;

use App\Models\GameRoom;
use App\Models\GameRoomAction;
use App\Models\GameRoomParticipant;
use App\Models\GameRoomState;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GameRoomActionService
{
    public function __construct(
        private readonly GameRoomActionHandlerRegistry $handlers,
        private readonly GameRoomStateService $states,
        private readonly GameRoomParticipantService $participants,
    ) {}

    public function submit(
        GameRoomState $state,
        GameRoomParticipant $participant,
        User $user,
        string $actionName,
        array $payload,
    ): array {
        $clientActionId = $payload['client_action_id'] ?? data_get($payload, 'metadata.client_action_id');
        $existing = $this->acceptedAction($state->room_id, $user->id, $participant->id, $clientActionId);

        if ($existing) {
            return [
                'action' => $existing,
                'response' => $existing->result_payload,
                'idempotent_replay' => true,
            ];
        }

        try {
            return DB::transaction(function () use (
                $state,
                $participant,
                $user,
                $actionName,
                $payload,
                $clientActionId,
            ): array {
                $lockedState = GameRoomState::query()
                    ->with(['room.participants', 'gameSession'])
                    ->lockForUpdate()
                    ->findOrFail($state->id);
                $existing = $this->acceptedAction(
                    $lockedState->room_id,
                    $user->id,
                    $participant->id,
                    $clientActionId,
                );

                if ($existing) {
                    return [
                        'action' => $existing,
                        'response' => $existing->result_payload,
                        'idempotent_replay' => true,
                    ];
                }

                if (isset($payload['expected_version'])
                    && (int) $payload['expected_version'] !== (int) $lockedState->version) {
                    throw ValidationException::withMessages([
                        'expected_version' => ['The room state has changed. Poll the latest state and retry.'],
                    ]);
                }

                $lockedParticipant = $this->participants->findForUser($lockedState->room, $user);
                if ($lockedParticipant->id !== $participant->id) {
                    throw ValidationException::withMessages([
                        'player_slot' => ['The participant does not belong to the authenticated user.'],
                    ]);
                }

                $handler = $this->handlers->for($lockedState->game_code, $lockedState->game_mode_code);
                $validatedPayload = $handler->validateAction(
                    $lockedState,
                    $lockedParticipant,
                    $actionName,
                    $payload,
                );
                $beforeVersion = (int) $lockedState->version;
                $nextState = $handler->applyAction(
                    $lockedState,
                    $lockedParticipant,
                    $actionName,
                    $validatedPayload,
                );
                $afterVersion = $beforeVersion + 1;

                $lockedState->forceFill([
                    'status' => $nextState['status'],
                    'version' => $afterVersion,
                    'current_participant_slot' => $nextState['current_player_slot'] ?? null,
                    'round_index' => $nextState['round_index'] ?? 1,
                    'turn_index' => $nextState['turn_index'] ?? 1,
                    'action_index' => (int) $lockedState->action_index + 1,
                    'state' => $nextState,
                    'allowed_actions' => $nextState['allowed_actions'] ?? [],
                    'winner_participant_slot' => $nextState['winner_slot'] ?? null,
                    'finished_at' => in_array($nextState['status'], ['finished', 'cancelled'], true)
                        ? now()
                        : null,
                ]);
                $lockedState->public_state = $handler->getPublicState($lockedState);
                $lockedState->save();

                $this->syncContainerStatus($lockedState, $lockedParticipant, $user, $actionName);
                $response = $this->states->responseData($lockedState, $user);
                $response['player_slot'] = (int) $lockedParticipant->participant_slot;

                $action = GameRoomAction::query()->create([
                    'room_id' => $lockedState->room_id,
                    'room_state_id' => $lockedState->id,
                    'game_session_id' => $lockedState->game_session_id,
                    'user_id' => $user->id,
                    'participant_id' => $lockedParticipant->id,
                    'participant_slot' => $lockedParticipant->participant_slot,
                    'action' => $actionName,
                    'action_status' => GameRoomAction::STATUS_ACCEPTED,
                    'client_action_id' => $clientActionId,
                    'request_payload' => $payload,
                    'result_payload' => $response,
                    'state_before_version' => $beforeVersion,
                    'state_after_version' => $afterVersion,
                ]);

                $lockedState->forceFill(['last_action_id' => $action->id])->save();

                return [
                    'action' => $action,
                    'response' => $response,
                    'idempotent_replay' => false,
                ];
            });
        } catch (ValidationException $exception) {
            GameRoomAction::query()->create([
                'room_id' => $state->room_id,
                'room_state_id' => $state->id,
                'game_session_id' => $state->game_session_id,
                'user_id' => $user->id,
                'participant_id' => $participant->id,
                'participant_slot' => $participant->participant_slot,
                'action' => $actionName,
                'action_status' => GameRoomAction::STATUS_REJECTED,
                'client_action_id' => $clientActionId,
                'request_payload' => $payload,
                'state_before_version' => $state->fresh()?->version,
                'rejection_reason' => collect($exception->errors())->flatten()->first() ?? $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    private function acceptedAction(
        int $roomId,
        int $userId,
        int $participantId,
        ?string $clientActionId,
    ): ?GameRoomAction {
        if (blank($clientActionId)) {
            return null;
        }

        return GameRoomAction::query()
            ->where('room_id', $roomId)
            ->where('user_id', $userId)
            ->where('participant_id', $participantId)
            ->where('client_action_id', $clientActionId)
            ->where('action_status', GameRoomAction::STATUS_ACCEPTED)
            ->first();
    }

    private function syncContainerStatus(
        GameRoomState $state,
        GameRoomParticipant $participant,
        User $user,
        string $actionName,
    ): void {
        $room = $state->room;
        $session = $state->gameSession;

        if ($actionName === 'leave') {
            $this->participants->markLeft($participant);
            $wasActive = $room?->status === GameRoom::STATUS_ACTIVE;

            $room?->forceFill([
                'status' => $wasActive ? GameRoom::STATUS_ABANDONED : GameRoom::STATUS_CANCELLED,
                'current_players' => max(0, (int) $room->current_players - 1),
                'finished_at' => now(),
                'last_activity_at' => now(),
            ])->save();

            $session?->forceFill([
                'status' => GameSession::STATUS_CANCELLED,
                'finished_at' => now(),
                'last_activity_at' => now(),
            ])->save();

            $user->forceFill([
                'current_session_id' => null,
                'last_seen_at' => now(),
            ])->save();

            return;
        }

        if ($state->status === 'finished') {
            $winnerUserId = $room?->participants()
                ->where('participant_slot', $state->winner_participant_slot)
                ->value('user_id');

            $room?->forceFill([
                'status' => GameRoom::STATUS_FINISHED,
                'finished_at' => now(),
                'last_activity_at' => now(),
            ])->save();

            $session?->forceFill([
                'status' => GameSession::STATUS_FINISHED,
                'winner_user_id' => $winnerUserId,
                'finished_at' => now(),
                'last_activity_at' => now(),
                'result_summary' => [
                    'winner_slot' => $state->winner_participant_slot,
                    'round_results' => data_get($state->state, 'round_results', []),
                ],
            ])->save();

            return;
        }

        $room?->forceFill(['last_activity_at' => now()])->save();
        $session?->forceFill(['last_activity_at' => now()])->save();
    }
}
