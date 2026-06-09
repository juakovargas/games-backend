<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dice_table_session_actions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('room_id')->nullable()->constrained('dice_table_rooms')->cascadeOnDelete();
            $table->foreignId('session_state_id')->nullable()->constrained('dice_table_session_states')->nullOnDelete();
            $table->foreignId('game_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('participant_id')->nullable()->constrained('dice_table_room_participants')->nullOnDelete();
            $table->unsignedTinyInteger('player_slot')->nullable()->index();
            $table->string('action', 80)->index();
            $table->string('action_status')->default('accepted');
            $table->string('client_action_id', 120)->nullable()->index();
            $table->json('request_payload')->nullable();
            $table->json('result_payload')->nullable();
            $table->unsignedInteger('state_before_version')->nullable();
            $table->unsignedInteger('state_after_version')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->timestamps();

            $table->index('room_id');
            $table->index('session_state_id');
            $table->index('user_id');
            $table->index('created_at');
            $table->index(
                ['game_session_id', 'user_id', 'client_action_id'],
                'dice_table_actions_session_user_client_index',
            );
        });

        Schema::table('dice_table_session_states', function (Blueprint $table): void {
            $table->foreign('last_action_id')
                ->references('id')
                ->on('dice_table_session_actions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('dice_table_session_states', function (Blueprint $table): void {
            $table->dropForeign(['last_action_id']);
        });

        Schema::dropIfExists('dice_table_session_actions');
    }
};
