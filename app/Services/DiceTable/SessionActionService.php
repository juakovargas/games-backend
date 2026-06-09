<?php

namespace App\Services\DiceTable;

use App\Models\DiceTableRoom;
use App\Models\DiceTableRoomParticipant;
use App\Models\DiceTableSessionAction;
use App\Models\DiceTableSessionState;
use App\Models\GameSession;
use App\Models\User;
use App\Services\Games\Online\GameModeActionHandlerRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SessionActionService
{
    public function __construct(
        private readonly GameModeActionHandlerRegistry $handlers,
        private readonly TurnBasedSessionStateService $sessionStates,
        private readonly RoomParticipantService $participants,
    ) {}

    public function submit(
        DiceTableSessionState $sessionState,
        DiceTableRoomParticipant $participant,
        User $user,
        string $actionName,
        array $payload,
    ): array {
        $clientActionId = data_get($payload, 'metadata.client_action_id');

        if (filled($clientActionId)) {
            $existing = DiceTableSessionAction::query()
                ->where('game_session_id', $sessionState->game_session_id)
                ->where('user_id', $user->id)
                ->where('client_action_id', $clientActionId)
                ->where('action_status', DiceTableSessionAction::STATUS_ACCEPTED)
                ->first();

            if ($existing) {
                return [
                    'action' => $existing,
                    'response' => $existing->result_payload,
                    'idempotent_replay' => true,
                ];
            }
        }

        try {
            return DB::transaction(function () use (
                $sessionState,
                $participant,
                $user,
                $actionName,
                $payload,
                $clientActionId,
            ): array {
                $lockedState = DiceTableSessionState::query()
                    ->with(['room.participants', 'gameSession'])
                    ->lockForUpdate()
                    ->findOrFail($sessionState->id);

                if (filled($clientActionId)) {
                    $existing = DiceTableSessionAction::query()
                        ->where('game_session_id', $lockedState->game_session_id)
                        ->where('user_id', $user->id)
                        ->where('client_action_id', $clientActionId)
                        ->where('action_status', DiceTableSessionAction::STATUS_ACCEPTED)
                        ->first();

                    if ($existing) {
                        return [
                            'action' => $existing,
                            'response' => $existing->result_payload,
                            'idempotent_replay' => true,
                        ];
                    }
                }

                if (isset($payload['expected_version'])
                    && (int) $payload['expected_version'] !== (int) $lockedState->version) {
                    throw ValidationException::withMessages([
                        'expected_version' => ['The session state has changed. Poll the latest state and retry.'],
                    ]);
                }

                $handler = $this->handlers->for($lockedState->game_mode_code);
                $validatedPayload = $handler->validateAction(
                    $lockedState->state,
                    $participant,
                    $actionName,
                    $payload,
                );
                $beforeVersion = (int) $lockedState->version;
                $nextState = $handler->applyAction(
                    $lockedState->state,
                    $participant,
                    $actionName,
                    $validatedPayload,
                );
                $afterVersion = $beforeVersion + 1;

                $lockedState->forceFill([
                    'status' => $nextState['status'],
                    'version' => $afterVersion,
                    'current_player_slot' => $nextState['current_player_slot'],
                    'round_index' => $nextState['round_index'],
                    'turn_index' => $nextState['turn_index'],
                    'roll_index' => $nextState['roll_index'],
                    'state' => $nextState,
                    'public_state' => $handler->getPublicState($nextState),
                    'allowed_actions' => $nextState['allowed_actions'],
                    'winner_slot' => $nextState['winner_slot'],
                    'finished_at' => in_array($nextState['status'], ['finished', 'cancelled'], true)
                        ? now()
                        : null,
                ])->save();

                $this->syncContainerStatus($lockedState, $participant, $user, $actionName);

                $lockedState->loadMissing(['room', 'gameSession']);
                $response = $this->sessionStates->responseData($lockedState, $user);
                $response['player_slot'] = (int) $participant->player_slot;

                $action = DiceTableSessionAction::query()->create([
                    'room_id' => $lockedState->room_id,
                    'session_state_id' => $lockedState->id,
                    'game_session_id' => $lockedState->game_session_id,
                    'user_id' => $user->id,
                    'participant_id' => $participant->id,
                    'player_slot' => $participant->player_slot,
                    'action' => $actionName,
                    'action_status' => DiceTableSessionAction::STATUS_ACCEPTED,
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
            DiceTableSessionAction::query()->create([
                'room_id' => $sessionState->room_id,
                'session_state_id' => $sessionState->id,
                'game_session_id' => $sessionState->game_session_id,
                'user_id' => $user->id,
                'participant_id' => $participant->id,
                'player_slot' => $participant->player_slot,
                'action' => $actionName,
                'action_status' => DiceTableSessionAction::STATUS_REJECTED,
                'client_action_id' => $clientActionId,
                'request_payload' => $payload,
                'state_before_version' => $sessionState->fresh()?->version,
                'rejection_reason' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    private function syncContainerStatus(
        DiceTableSessionState $sessionState,
        DiceTableRoomParticipant $participant,
        User $user,
        string $actionName,
    ): void {
        $room = $sessionState->room;
        $gameSession = $sessionState->gameSession;

        if ($actionName === 'leave') {
            $this->participants->markLeft($participant);
            $wasActive = $room?->status === DiceTableRoom::STATUS_ACTIVE;

            $room?->forceFill([
                'status' => $wasActive
                    ? DiceTableRoom::STATUS_ABANDONED
                    : DiceTableRoom::STATUS_CANCELLED,
                'finished_at' => now(),
            ])->save();

            $gameSession?->forceFill([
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

        if ($sessionState->status === 'finished') {
            $winnerUserId = $room?->participants()
                ->where('player_slot', $sessionState->winner_slot)
                ->value('user_id');

            $room?->forceFill([
                'status' => DiceTableRoom::STATUS_FINISHED,
                'finished_at' => now(),
            ])->save();

            $gameSession?->forceFill([
                'status' => GameSession::STATUS_FINISHED,
                'winner_user_id' => $winnerUserId,
                'finished_at' => now(),
                'last_activity_at' => now(),
                'result_summary' => [
                    'winner_slot' => $sessionState->winner_slot,
                    'round_results' => data_get($sessionState->state, 'round_results', []),
                ],
            ])->save();

            return;
        }

        $gameSession?->forceFill(['last_activity_at' => now()])->save();
    }
}
