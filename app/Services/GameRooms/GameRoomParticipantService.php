<?php

namespace App\Services\GameRooms;

use App\Models\GameParticipant;
use App\Models\GameRoom;
use App\Models\GameRoomParticipant;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class GameRoomParticipantService
{
    public function addHost(
        GameRoom $room,
        User $user,
        ?GameSession $session = null,
        array $metadata = [],
    ): GameRoomParticipant {
        return $this->joinPlayer($room, $user, null, $metadata, true, $session);
    }

    public function joinPlayer(
        GameRoom $room,
        User $user,
        ?string $displayName = null,
        array $metadata = [],
        bool $isHost = false,
        ?GameSession $session = null,
    ): GameRoomParticipant {
        $existing = $room->participants()->where('user_id', $user->id)->first();

        if ($existing && ! in_array($existing->status, [
            GameRoomParticipant::STATUS_LEFT,
            GameRoomParticipant::STATUS_DISCONNECTED,
        ], true)) {
            return $existing;
        }

        $occupiedSlots = $room->participants()
            ->where('participant_type', 'player')
            ->whereNotIn('status', [
                GameRoomParticipant::STATUS_LEFT,
                GameRoomParticipant::STATUS_DISCONNECTED,
            ])
            ->pluck('participant_slot')
            ->map(static fn (mixed $slot): int => (int) $slot)
            ->all();

        $slot = collect(range(1, (int) $room->max_players))
            ->first(fn (int $candidate): bool => ! in_array($candidate, $occupiedSlots, true));

        if ($slot === null) {
            throw ValidationException::withMessages([
                'room' => ['This room is full.'],
            ]);
        }

        $participant = $existing ?? new GameRoomParticipant([
            'room_id' => $room->id,
            'user_id' => $user->id,
        ]);

        $participant->fill([
            'player_profile_id' => $user->playerProfile()->value('id'),
            'participant_slot' => $existing?->participant_slot ?? $slot,
            'display_name' => $displayName ?: $user->playerProfile()->value('display_name') ?: $user->name,
            'auth_provider' => $metadata['auth_provider'] ?? 'local',
            'participant_type' => 'player',
            'status' => GameRoomParticipant::STATUS_READY,
            'is_host' => $isHost || (bool) $participant->is_host,
            'is_ai' => false,
            'joined_at' => now(),
            'left_at' => null,
            'last_seen_at' => now(),
            'metadata' => $metadata ?: null,
        ])->save();

        if ($session) {
            GameParticipant::query()->updateOrCreate(
                [
                    'game_session_id' => $session->id,
                    'user_id' => $user->id,
                ],
                [
                    'guest_name' => $participant->display_name,
                    'player_number' => $participant->participant_slot,
                    'status' => GameParticipant::STATUS_READY,
                    'joined_at' => now(),
                    'left_at' => null,
                    'metadata' => ['game_room_participant_uuid' => $participant->uuid],
                ],
            );
        }

        return $participant;
    }

    public function markReady(GameRoomParticipant $participant): void
    {
        $participant->forceFill([
            'status' => GameRoomParticipant::STATUS_READY,
            'last_seen_at' => now(),
        ])->save();
    }

    public function markDisconnected(GameRoomParticipant $participant): void
    {
        $participant->forceFill([
            'status' => GameRoomParticipant::STATUS_DISCONNECTED,
            'last_seen_at' => now(),
        ])->save();
    }

    public function markLeft(GameRoomParticipant $participant): void
    {
        $participant->forceFill([
            'status' => GameRoomParticipant::STATUS_LEFT,
            'left_at' => now(),
            'last_seen_at' => now(),
        ])->save();

        $sessionId = $participant->room?->currentState?->game_session_id;
        if ($sessionId && $participant->user_id) {
            GameParticipant::query()
                ->where('game_session_id', $sessionId)
                ->where('user_id', $participant->user_id)
                ->update([
                    'status' => GameParticipant::STATUS_LEFT,
                    'left_at' => now(),
                ]);
        }
    }

    public function findForUser(GameRoom $room, User $user): GameRoomParticipant
    {
        $participant = $room->participants()
            ->where('user_id', $user->id)
            ->whereNotIn('status', [
                GameRoomParticipant::STATUS_LEFT,
                GameRoomParticipant::STATUS_DISCONNECTED,
            ])
            ->first();

        if (! $participant) {
            throw new AuthorizationException('You are not a participant in this room.');
        }

        return $participant;
    }
}
