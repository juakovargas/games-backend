<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dice_table_user_stats', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('games_played')->default(0);
            $table->unsignedInteger('games_won')->default(0);
            $table->unsignedInteger('games_lost')->default(0);
            $table->unsignedInteger('games_drawn')->default(0);
            $table->unsignedInteger('vs_ai_games_played')->default(0);
            $table->unsignedInteger('vs_ai_games_won')->default(0);
            $table->unsignedInteger('local_games_played')->default(0);
            $table->unsignedInteger('online_games_played')->default(0);
            $table->unsignedInteger('total_rolls')->default(0);
            $table->unsignedInteger('server_rolls')->default(0);
            $table->unsignedInteger('local_fallback_rolls')->default(0);
            $table->string('best_dice_poker_hand_code', 80)->nullable();
            $table->integer('best_dice_poker_hand_rank')->nullable();
            $table->json('best_dice_poker_hand_faces')->nullable();
            $table->timestamp('best_dice_poker_hand_at')->nullable();
            $table->json('hand_counts')->nullable();
            $table->string('favorite_dice_type', 80)->nullable();
            $table->string('favorite_game_mode_code', 80)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dice_table_user_stats');
    }
};
