<?php

namespace App\Services\DiceTable;

use App\Models\DiceTableRoom;
use App\Models\DiceTableRoomParticipant;
use App\Models\GameParticipant;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class RoomParticipantService
{
    public function join(
        DiceTableRoom $room,
        User $user,
        ?string $displayName = null,
        array $metadata = [],
        bool $isHost = false,
    ): DiceTableRoomParticipant {
        $existing = $room->participants()->where('user_id', $user->id)->first();
        if ($existing && ! in_array($existing->status, [
            DiceTableRoomParticipant::STATUS_LEFT,
            DiceTableRoomParticipant::STATUS_DISCONNECTED,
        ], true)) {
            return $existing;
        }

        $occupiedSlots = $room->participants()
            ->whereNotIn('status', [
                DiceTableRoomParticipant::STATUS_LEFT,
                DiceTableRoomParticipant::STATUS_DISCONNECTED,
            ])
            ->pluck('player_slot')
            ->map(static fn (mixed $slot): int => (int) $slot)
            ->all();

        $slot = collect(range(1, (int) $room->max_players))
            ->first(fn (int $candidate): bool => ! in_array($candidate, $occupiedSlots, true));

        if ($slot === null) {
            throw ValidationException::withMessages([
                'room' => ['This room is full.'],
            ]);
        }

        $participant = $existing ?? new DiceTableRoomParticipant([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'player_slot' => $slot,
        ]);

        $participant->fill([
            'player_profile_id' => $user->playerProfile()->value('id'),
            'display_name' => $displayName ?: $user->playerProfile()->value('display_name') ?: $user->name,
            'auth_provider' => $metadata['auth_provider'] ?? 'local',
            'participant_type' => 'player',
            'status' => DiceTableRoomParticipant::STATUS_READY,
            'is_host' => $isHost,
            'is_ai' => false,
            'last_seen_at' => now(),
            'joined_at' => now(),
            'left_at' => null,
            'metadata' => $metadata ?: null,
        ])->save();

        $state = $room->sessionState()->first();
        if ($state?->game_session_id) {
            GameParticipant::query()->updateOrCreate(
                [
                    'game_session_id' => $state->game_session_id,
                    'user_id' => $user->id,
                ],
                [
                    'guest_name' => $participant->display_name,
                    'player_number' => $participant->player_slot,
                    'status' => GameParticipant::STATUS_READY,
                    'joined_at' => now(),
                    'left_at' => null,
                    'metadata' => ['dice_table_room_participant_uuid' => $participant->uuid],
                ],
            );
        }

        return $participant;
    }

    public function findForUser(DiceTableRoom $room, User $user): DiceTableRoomParticipant
    {
        $participant = $room->participants()
            ->where('user_id', $user->id)
            ->whereNotIn('status', [
                DiceTableRoomParticipant::STATUS_LEFT,
                DiceTableRoomParticipant::STATUS_DISCONNECTED,
            ])
            ->first();

        if (! $participant) {
            throw new AuthorizationException('You are not a participant in this room.');
        }

        return $participant;
    }

    public function markLeft(DiceTableRoomParticipant $participant): void
    {
        $participant->forceFill([
            'status' => DiceTableRoomParticipant::STATUS_LEFT,
            'last_seen_at' => now(),
            'left_at' => now(),
        ])->save();

        $state = $participant->room?->sessionState;
        if ($state?->game_session_id && $participant->user_id) {
            GameParticipant::query()
                ->where('game_session_id', $state->game_session_id)
                ->where('user_id', $participant->user_id)
                ->update([
                    'status' => GameParticipant::STATUS_LEFT,
                    'left_at' => now(),
                ]);
        }
    }
}
