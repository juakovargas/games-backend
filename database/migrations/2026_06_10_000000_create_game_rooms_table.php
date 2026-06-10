<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_rooms', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('room_code', 6)->nullable()->unique();
            $table->foreignId('game_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_mode_id')->nullable()->constrained()->nullOnDelete();
            $table->string('game_code', 80)->index();
            $table->string('game_mode_code', 80)->nullable()->index();
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('visibility')->default('private')->index();
            $table->string('status')->default('waiting')->index();
            $table->string('room_type')->nullable();
            $table->unsignedTinyInteger('max_players')->default(2);
            $table->unsignedTinyInteger('min_players')->default(2);
            $table->unsignedTinyInteger('current_players')->default(0);
            $table->unsignedInteger('max_spectators')->nullable();
            $table->unsignedInteger('current_spectators')->default(0);
            $table->json('rules')->nullable();
            $table->json('settings')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('last_activity_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_rooms');
    }
};
