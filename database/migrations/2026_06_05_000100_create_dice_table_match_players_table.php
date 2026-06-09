<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dice_table_match_players', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('match_summary_id')->constrained('dice_table_match_summaries')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('player_index');
            $table->string('display_name')->nullable();
            $table->string('auth_provider', 80)->nullable();
            $table->boolean('is_ai')->default(false);
            $table->string('ai_difficulty', 80)->nullable();
            $table->unsignedTinyInteger('final_position')->nullable();
            $table->unsignedInteger('rounds_won')->default(0);
            $table->unsignedInteger('total_rolls')->default(0);
            $table->string('best_hand_code', 80)->nullable();
            $table->string('best_hand_label', 120)->nullable();
            $table->json('best_hand_faces')->nullable();
            $table->integer('best_hand_rank')->nullable();
            $table->json('hand_counts')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('match_summary_id');
            $table->index('user_id');
            $table->index('player_index');
            $table->index('is_ai');
            $table->index('best_hand_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dice_table_match_players');
    }
};
