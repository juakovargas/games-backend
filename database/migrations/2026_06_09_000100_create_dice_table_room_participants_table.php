<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dice_table_room_participants', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('room_id')->constrained('dice_table_rooms')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('player_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('player_slot');
            $table->string('display_name', 120)->nullable();
            $table->string('auth_provider', 40)->nullable();
            $table->string('participant_type')->default('player');
            $table->string('status')->default('joined')->index();
            $table->boolean('is_host')->default(false)->index();
            $table->boolean('is_ai')->default(false)->index();
            $table->string('ai_difficulty', 40)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['room_id', 'player_slot']);
            $table->index('room_id');
            $table->index('user_id');
            $table->index('player_slot');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dice_table_room_participants');
    }
};
