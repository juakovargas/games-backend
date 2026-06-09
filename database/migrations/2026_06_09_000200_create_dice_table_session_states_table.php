<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dice_table_session_states', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('room_id')->nullable()->constrained('dice_table_rooms')->cascadeOnDelete();
            $table->foreignId('game_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_mode_id')->nullable()->constrained()->nullOnDelete();
            $table->string('game_code')->default('dice-table');
            $table->string('game_mode_code', 80)->index();
            $table->string('status')->default('waiting')->index();
            $table->unsignedInteger('version')->default(1);
            $table->unsignedTinyInteger('current_player_slot')->nullable()->index();
            $table->unsignedInteger('round_index')->default(1);
            $table->unsignedInteger('turn_index')->default(1);
            $table->unsignedInteger('roll_index')->default(0);
            $table->json('state');
            $table->json('public_state')->nullable();
            $table->json('private_state')->nullable();
            $table->json('allowed_actions')->nullable();
            $table->unsignedBigInteger('last_action_id')->nullable();
            $table->unsignedTinyInteger('winner_slot')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('room_id');
            $table->index('game_session_id');
            $table->index('version');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dice_table_session_states');
    }
};
