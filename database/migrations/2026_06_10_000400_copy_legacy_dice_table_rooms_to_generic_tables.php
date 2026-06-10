<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dice_table_rooms') || DB::table('game_rooms')->exists()) {
            return;
        }

        DB::transaction(function (): void {
            DB::table('game_rooms')->insert(
                DB::table('dice_table_rooms')->orderBy('id')->get()->map(fn (object $room): array => [
                    'id' => $room->id,
                    'uuid' => $room->uuid,
                    'room_code' => $room->room_code,
                    'game_id' => $room->game_id,
                    'game_mode_id' => $room->game_mode_id,
                    'game_code' => $room->game_code,
                    'game_mode_code' => $room->game_mode_code,
                    'owner_user_id' => $room->owner_user_id,
                    'visibility' => $room->visibility,
                    'status' => $room->status,
                    'room_type' => 'match',
                    'max_players' => $room->max_players,
                    'min_players' => $room->player_count,
                    'current_players' => 0,
                    'max_spectators' => null,
                    'current_spectators' => $room->spectator_count,
                    'rules' => $room->rules,
                    'settings' => $room->settings,
                    'metadata' => $room->metadata,
                    'started_at' => $room->started_at,
                    'finished_at' => $room->finished_at,
                    'last_activity_at' => $room->updated_at,
                    'created_at' => $room->created_at,
                    'updated_at' => $room->updated_at,
                ])->all(),
            );

            if (Schema::hasTable('dice_table_room_participants')) {
                DB::table('game_room_participants')->insert(
                    DB::table('dice_table_room_participants')->orderBy('id')->get()->map(
                        fn (object $participant): array => [
                            'id' => $participant->id,
                            'uuid' => $participant->uuid,
                            'room_id' => $participant->room_id,
                            'user_id' => $participant->user_id,
                            'player_profile_id' => $participant->player_profile_id,
                            'participant_slot' => $participant->player_slot,
                            'display_name' => $participant->display_name,
                            'auth_provider' => $participant->auth_provider,
                            'participant_type' => $participant->participant_type,
                            'status' => $participant->status,
                            'is_host' => $participant->is_host,
                            'is_ai' => $participant->is_ai,
                            'ai_difficulty' => $participant->ai_difficulty,
                            'joined_at' => $participant->joined_at,
                            'left_at' => $participant->left_at,
                            'last_seen_at' => $participant->last_seen_at,
                            'metadata' => $participant->metadata,
                            'created_at' => $participant->created_at,
                            'updated_at' => $participant->updated_at,
                        ],
                    )->all(),
                );
            }

            if (Schema::hasTable('dice_table_session_states')) {
                DB::table('game_room_states')->insert(
                    DB::table('dice_table_session_states')->orderBy('id')->get()->map(
                        fn (object $state): array => [
                            'id' => $state->id,
                            'uuid' => $state->uuid,
                            'room_id' => $state->room_id,
                            'game_session_id' => $state->game_session_id,
                            'game_id' => $state->game_id,
                            'game_mode_id' => $state->game_mode_id,
                            'game_code' => $state->game_code,
                            'game_mode_code' => $state->game_mode_code,
                            'status' => $state->status,
                            'version' => $state->version,
                            'current_participant_slot' => $state->current_player_slot,
                            'round_index' => $state->round_index,
                            'turn_index' => $state->turn_index,
                            'action_index' => 0,
                            'state' => $state->state,
                            'public_state' => $state->public_state,
                            'private_state' => $state->private_state,
                            'allowed_actions' => $state->allowed_actions,
                            'winner_participant_slot' => $state->winner_slot,
                            'last_action_id' => null,
                            'started_at' => $state->started_at,
                            'finished_at' => $state->finished_at,
                            'metadata' => $state->metadata,
                            'created_at' => $state->created_at,
                            'updated_at' => $state->updated_at,
                        ],
                    )->all(),
                );
            }

            if (Schema::hasTable('dice_table_session_actions')) {
                DB::table('game_room_actions')->insert(
                    DB::table('dice_table_session_actions')->orderBy('id')->get()->map(
                        fn (object $action): array => [
                            'id' => $action->id,
                            'uuid' => $action->uuid,
                            'room_id' => $action->room_id,
                            'room_state_id' => $action->session_state_id,
                            'game_session_id' => $action->game_session_id,
                            'user_id' => $action->user_id,
                            'participant_id' => $action->participant_id,
                            'participant_slot' => $action->player_slot,
                            'action' => $action->action,
                            'action_status' => $action->action_status,
                            'client_action_id' => $action->client_action_id,
                            'request_payload' => $action->request_payload,
                            'result_payload' => $action->result_payload,
                            'state_before_version' => $action->state_before_version,
                            'state_after_version' => $action->state_after_version,
                            'rejection_reason' => $action->rejection_reason,
                            'created_at' => $action->created_at,
                            'updated_at' => $action->updated_at,
                        ],
                    )->all(),
                );

                DB::table('dice_table_session_states')->orderBy('id')->each(function (object $state): void {
                    DB::table('game_room_states')->where('id', $state->id)->update([
                        'last_action_id' => $state->last_action_id,
                        'action_index' => DB::table('game_room_actions')
                            ->where('room_state_id', $state->id)
                            ->count(),
                    ]);
                });
            }

            DB::table('game_rooms')->orderBy('id')->each(function (object $room): void {
                DB::table('game_rooms')->where('id', $room->id)->update([
                    'current_players' => DB::table('game_room_participants')
                        ->where('room_id', $room->id)
                        ->where('participant_type', 'player')
                        ->whereNotIn('status', ['left', 'disconnected'])
                        ->count(),
                ]);
            });
        });
    }

    public function down(): void
    {
        // Legacy tables remain untouched; generic table rollback is handled by their migrations.
    }
};
