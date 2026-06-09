<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dice_table_rooms', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('room_code', 6)->unique();
            $table->foreignId('game_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_mode_id')->nullable()->constrained()->nullOnDelete();
            $table->string('game_code')->default('dice-table');
            $table->string('game_mode_code', 80)->index();
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('visibility')->default('private')->index();
            $table->string('status')->default('waiting')->index();
            $table->unsignedTinyInteger('player_count')->default(2);
            $table->unsignedTinyInteger('max_players')->default(2);
            $table->unsignedInteger('spectator_count')->default(0);
            $table->json('rules')->nullable();
            $table->json('settings')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index('owner_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dice_table_rooms');
    }
};
