<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dice_table_match_summaries', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_mode_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('backend_session_uuid', 80)->nullable();
            $table->string('game_code', 80)->default('dice-table');
            $table->string('game_mode_code', 80);
            $table->string('play_mode', 80)->nullable();
            $table->string('ai_difficulty', 80)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->unsignedTinyInteger('player_count')->nullable();
            $table->unsignedTinyInteger('winner_player_index')->nullable();
            $table->string('winner_display_name')->nullable();
            $table->string('best_hand_code', 80)->nullable();
            $table->string('best_hand_label', 120)->nullable();
            $table->json('best_hand_faces')->nullable();
            $table->integer('best_hand_rank')->nullable();
            $table->unsignedTinyInteger('best_hand_player_index')->nullable();
            $table->unsignedInteger('best_hand_round')->nullable();
            $table->json('hand_counts')->nullable();
            $table->json('roll_source_summary')->nullable();
            $table->json('final_result_summary')->nullable();
            $table->json('metadata')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('game_mode_code');
            $table->index('play_mode');
            $table->index('ai_difficulty');
            $table->index('best_hand_code');
            $table->index('winner_player_index');
            $table->index('started_at');
            $table->index('finished_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dice_table_match_summaries');
    }
};
