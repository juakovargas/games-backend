<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('player_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('display_name');
            $table->string('avatar_url')->nullable();
            $table->string('country', 2)->nullable();
            $table->string('language', 10)->nullable();
            $table->unsignedInteger('total_games_played')->default(0);
            $table->unsignedInteger('total_games_won')->default(0);
            $table->unsignedInteger('total_games_lost')->default(0);
            $table->unsignedInteger('total_games_drawn')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_profiles');
    }
};
