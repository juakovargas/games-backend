<?php

namespace App\Services\GameRooms;

use App\Models\Game;
use App\Models\GameMode;
use App\Models\GameParticipant;
use App\Models\GameRoom;
use App\Models\GameRoomParticipant;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GameRoomService
{
    public function __construct(
        private readonly GameRoomParticipantService $participants,
        private readonly GameRoomStateService $states,
        private readonly GameRoomActionHandlerRegistry $handlers,
        private readonly GameRoomCodeGenerator $codes,
    ) {}

    public function create(User $owner, array $data): array
    {
        $game = Game::query()
            ->where('code', $data['game_code'])
            ->where('is_active', true)
            ->firstOrFail();
        $mode = null;

        if (filled($data['game_mode_code'] ?? null)) {
            $mode = GameMode::query()
                ->where('game_id', $game->id)
                ->where('code', $data['game_mode_code'])
                ->where('is_active', true)
                ->first();

            if (! $mode) {
                throw ValidationException::withMessages([
                    'game_mode_code' => ['The selected game mode is invalid for this game.'],
                ]);
            }
        }

        $this->handlers->for($game->code, $mode?->code);

        if ($game->code === 'dice-table' && $mode?->code === 'dice_poker' && (int) $data['player_count'] !== 2) {
            throw ValidationException::withMessages([
                'player_count' => ['Dice Poker online rooms currently require exactly 2 players.'],
            ]);
        }

        return DB::transaction(function () use ($owner, $data, $game, $mode): array {
            $session = GameSession::query()->create([
                'game_id' => $game->id,
                'game_mode_id' => $mode?->id,
                'status' => GameSession::STATUS_WAITING,
                'created_by_user_id' => $owner->id,
                'settings' => $data['rules'] ?? null,
                'metadata' => [
                    'online_room' => true,
                    'generic_game_room' => true,
                    'room_visibility' => $data['visibility'],
                    'client_metadata' => $data['metadata'] ?? null,
                ],
                'last_activity_at' => now(),
            ]);

            $room = GameRoom::query()->create([
                'room_code' => $this->codes->generate(),
                'game_id' => $game->id,
                'game_mode_id' => $mode?->id,
                'game_code' => $game->code,
                'game_mode_code' => $mode?->code,
                'owner_user_id' => $owner->id,
                'visibility' => $data['visibility'],
                'status' => GameRoom::STATUS_WAITING,
                'room_type' => 'match',
                'max_players' => $data['player_count'],
                'min_players' => $data['player_count'],
                'current_players' => 1,
                'rules' => $data['rules'] ?? null,
                'settings' => $data['settings'] ?? null,
                'metadata' => $data['metadata'] ?? null,
                'last_activity_at' => now(),
            ]);

            $host = $this->participants->addHost(
                $room,
                $owner,
                $session,
                $data['metadata'] ?? [],
            );
            $state = $this->states->createInitialState($room, $session);

            $owner->forceFill([
                'current_game_id' => $game->id,
                'current_session_id' => $session->id,
                'last_seen_at' => now(),
            ])->save();

            return compact('room', 'host', 'session', 'state');
        });
    }

    public function join(
        GameRoom $room,
        User $user,
        ?string $displayName = null,
        array $metadata = [],
    ): array {
        return DB::transaction(function () use ($room, $user, $displayName, $metadata): array {
            $room = GameRoom::query()->lockForUpdate()->findOrFail($room->id);

            if (! in_array($room->status, [
                GameRoom::STATUS_WAITING,
                GameRoom::STATUS_READY,
            ], true)) {
                throw ValidationException::withMessages([
                    'room' => ['This room is not joinable.'],
                ]);
            }

            $state = $room->currentState()->with('gameSession')->lockForUpdate()->firstOrFail();
            $participant = $this->participants->joinPlayer(
                $room,
                $user,
                $displayName,
                $metadata,
                false,
                $state->gameSession,
            );
            $activePlayers = $room->participants()
                ->where('participant_type', 'player')
                ->whereNotIn('status', [
                    GameRoomParticipant::STATUS_LEFT,
                    GameRoomParticipant::STATUS_DISCONNECTED,
                ])
                ->count();

            $room->forceFill([
                'current_players' => $activePlayers,
                'last_activity_at' => now(),
            ])->save();

            if ($activePlayers >= (int) $room->min_players) {
                $room->forceFill([
                    'status' => GameRoom::STATUS_ACTIVE,
                    'started_at' => $room->started_at ?? now(),
                ])->save();

                $state->gameSession?->forceFill([
                    'status' => GameSession::STATUS_ACTIVE,
                    'started_at' => $state->gameSession->started_at ?? now(),
                    'last_activity_at' => now(),
                ])->save();

                if ($state->gameSession) {
                    $state->gameSession->participants()->update([
                        'status' => GameParticipant::STATUS_PLAYING,
                    ]);
                }

                $state = $this->states->activate($state);
            }

            $user->forceFill([
                'current_game_id' => $room->game_id,
                'current_session_id' => $state->game_session_id,
                'last_seen_at' => now(),
            ])->save();

            return compact('room', 'participant', 'state');
        });
    }

    public function findByCode(string $roomCode): GameRoom
    {
        return GameRoom::query()
            ->where('room_code', strtoupper($roomCode))
            ->firstOrFail();
    }

    public function findByUuid(string $uuid): GameRoom
    {
        return GameRoom::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function updateStatus(GameRoom $room, string $status): GameRoom
    {
        $room->forceFill([
            'status' => $status,
            'last_activity_at' => now(),
        ])->save();

        return $room->refresh();
    }

    public function cancel(GameRoom $room): GameRoom
    {
        $room->forceFill([
            'status' => GameRoom::STATUS_CANCELLED,
            'finished_at' => now(),
            'last_activity_at' => now(),
        ])->save();

        return $room->refresh();
    }
}
