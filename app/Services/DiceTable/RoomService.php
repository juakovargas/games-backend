<?php

namespace App\Services\DiceTable;

use App\Models\DiceTableRoom;
use App\Models\DiceTableRoomParticipant;
use App\Models\Game;
use App\Models\GameMode;
use App\Models\GameParticipant;
use App\Models\GameSession;
use App\Models\User;
use App\Services\Games\Online\GameModeActionHandlerRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoomService
{
    public function __construct(
        private readonly RoomParticipantService $participants,
        private readonly TurnBasedSessionStateService $sessionStates,
        private readonly GameModeActionHandlerRegistry $handlers,
    ) {}

    public function create(User $owner, array $data): array
    {
        $game = Game::query()
            ->where('code', $data['game_code'])
            ->where('is_active', true)
            ->firstOrFail();
        $mode = GameMode::query()
            ->where('game_id', $game->id)
            ->where('code', $data['game_mode_code'])
            ->where('is_active', true)
            ->first();

        if (! $mode) {
            throw ValidationException::withMessages([
                'game_mode_code' => ['The selected game mode is invalid.'],
            ]);
        }

        $this->handlers->for($mode->code);

        if ($mode->code === 'dice_poker' && (int) $data['player_count'] !== 2) {
            throw ValidationException::withMessages([
                'player_count' => ['Dice Poker online rooms currently require exactly 2 players.'],
            ]);
        }

        return DB::transaction(function () use ($owner, $data, $game, $mode): array {
            $gameSession = GameSession::query()->create([
                'game_id' => $game->id,
                'game_mode_id' => $mode->id,
                'status' => GameSession::STATUS_WAITING,
                'created_by_user_id' => $owner->id,
                'settings' => $data['rules'] ?? null,
                'metadata' => [
                    'online_room' => true,
                    'room_visibility' => $data['visibility'],
                    'client_metadata' => $data['metadata'] ?? null,
                ],
                'last_activity_at' => now(),
            ]);

            $room = DiceTableRoom::query()->create([
                'room_code' => $this->generateUniqueCode(),
                'game_id' => $game->id,
                'game_mode_id' => $mode->id,
                'game_code' => $game->code,
                'game_mode_code' => $mode->code,
                'owner_user_id' => $owner->id,
                'visibility' => $data['visibility'],
                'status' => DiceTableRoom::STATUS_WAITING,
                'player_count' => $data['player_count'],
                'max_players' => $data['player_count'],
                'rules' => $data['rules'] ?? null,
                'settings' => null,
                'metadata' => $data['metadata'] ?? null,
            ]);

            $host = $room->participants()->create([
                'user_id' => $owner->id,
                'player_profile_id' => $owner->playerProfile()->value('id'),
                'player_slot' => 1,
                'display_name' => $owner->playerProfile()->value('display_name') ?: $owner->name,
                'auth_provider' => data_get($data, 'metadata.auth_provider', 'local'),
                'participant_type' => 'player',
                'status' => DiceTableRoomParticipant::STATUS_READY,
                'is_host' => true,
                'is_ai' => false,
                'last_seen_at' => now(),
                'joined_at' => now(),
                'metadata' => $data['metadata'] ?? null,
            ]);

            GameParticipant::query()->create([
                'game_session_id' => $gameSession->id,
                'user_id' => $owner->id,
                'guest_name' => $host->display_name,
                'player_number' => 1,
                'status' => GameParticipant::STATUS_READY,
                'joined_at' => now(),
                'metadata' => ['dice_table_room_participant_uuid' => $host->uuid],
            ]);

            $sessionState = $this->sessionStates->create($room, $gameSession);

            $owner->forceFill([
                'current_game_id' => $game->id,
                'current_session_id' => $gameSession->id,
                'last_seen_at' => now(),
            ])->save();

            return compact('room', 'host', 'gameSession', 'sessionState');
        });
    }

    public function join(
        DiceTableRoom $room,
        User $user,
        ?string $displayName = null,
        array $metadata = [],
    ): array {
        return DB::transaction(function () use ($room, $user, $displayName, $metadata): array {
            $room = DiceTableRoom::query()->lockForUpdate()->findOrFail($room->id);

            if (! in_array($room->status, [
                DiceTableRoom::STATUS_WAITING,
                DiceTableRoom::STATUS_READY,
            ], true)) {
                throw ValidationException::withMessages([
                    'room' => ['This room is not joinable.'],
                ]);
            }

            $participant = $this->participants->join($room, $user, $displayName, $metadata);
            $sessionState = $room->sessionState()->lockForUpdate()->firstOrFail();
            $activePlayers = $room->participants()
                ->where('participant_type', 'player')
                ->whereNotIn('status', [
                    DiceTableRoomParticipant::STATUS_LEFT,
                    DiceTableRoomParticipant::STATUS_DISCONNECTED,
                ])
                ->count();

            if ($activePlayers >= (int) $room->player_count) {
                $room->forceFill([
                    'status' => DiceTableRoom::STATUS_ACTIVE,
                    'started_at' => $room->started_at ?? now(),
                ])->save();

                $gameSession = $sessionState->gameSession;
                $gameSession?->forceFill([
                    'status' => GameSession::STATUS_ACTIVE,
                    'started_at' => $gameSession->started_at ?? now(),
                    'last_activity_at' => now(),
                ])->save();

                if ($gameSession) {
                    $gameSession->participants()->update([
                        'status' => GameParticipant::STATUS_PLAYING,
                    ]);
                }

                $sessionState = $this->sessionStates->activate($sessionState);
            }

            $user->forceFill([
                'current_game_id' => $room->game_id,
                'current_session_id' => $sessionState->game_session_id,
                'last_seen_at' => now(),
            ])->save();

            return compact('room', 'participant', 'sessionState');
        });
    }

    public function findByCode(string $roomCode): DiceTableRoom
    {
        return DiceTableRoom::query()
            ->where('room_code', strtoupper($roomCode))
            ->firstOrFail();
    }

    private function generateUniqueCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $code = collect(range(1, 6))
                ->map(fn (): string => $alphabet[random_int(0, strlen($alphabet) - 1)])
                ->implode('');

            if (! DiceTableRoom::query()->where('room_code', $code)->exists()) {
                return $code;
            }
        }

        throw ValidationException::withMessages([
            'room_code' => ['A unique room code could not be generated. Please retry.'],
        ]);
    }
}
