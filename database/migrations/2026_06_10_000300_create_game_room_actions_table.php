<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_room_actions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('room_id')->constrained('game_rooms')->cascadeOnDelete();
            $table->foreignId('room_state_id')->nullable()->constrained('game_room_states')->nullOnDelete();
            $table->foreignId('game_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('participant_id')->nullable()->constrained('game_room_participants')->nullOnDelete();
            $table->unsignedTinyInteger('participant_slot')->nullable()->index();
            $table->string('action', 80)->index();
            $table->string('action_status')->default('accepted')->index();
            $table->string('client_action_id', 120)->nullable()->index();
            $table->json('request_payload')->nullable();
            $table->json('result_payload')->nullable();
            $table->unsignedInteger('state_before_version')->nullable();
            $table->unsignedInteger('state_after_version')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'user_id', 'participant_id', 'client_action_id'], 'game_room_actions_idempotency_index');
            $table->index('created_at');
        });

        Schema::table('game_room_states', function (Blueprint $table): void {
            $table->foreign('last_action_id')
                ->references('id')
                ->on('game_room_actions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('game_room_states', function (Blueprint $table): void {
            $table->dropForeign(['last_action_id']);
        });

        Schema::dropIfExists('game_room_actions');
    }
};
