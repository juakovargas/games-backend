<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_room_states', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('room_id')->constrained('game_rooms')->cascadeOnDelete();
            $table->foreignId('game_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_mode_id')->nullable()->constrained()->nullOnDelete();
            $table->string('game_code', 80)->index();
            $table->string('game_mode_code', 80)->nullable()->index();
            $table->string('status')->default('waiting')->index();
            $table->unsignedInteger('version')->default(1)->index();
            $table->unsignedTinyInteger('current_participant_slot')->nullable()->index();
            $table->unsignedInteger('round_index')->default(1);
            $table->unsignedInteger('turn_index')->default(1);
            $table->unsignedInteger('action_index')->default(0);
            $table->json('state');
            $table->json('public_state')->nullable();
            $table->json('private_state')->nullable();
            $table->json('allowed_actions')->nullable();
            $table->unsignedTinyInteger('winner_participant_slot')->nullable();
            $table->unsignedBigInteger('last_action_id')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_room_states');
    }
};
