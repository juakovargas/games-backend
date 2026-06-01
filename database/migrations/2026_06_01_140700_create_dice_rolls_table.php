<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dice_rolls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('game_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_participant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('roll_uuid')->unique();
            $table->unsignedTinyInteger('dice_count')->default(5);
            $table->string('dice_type')->default('poker');
            $table->json('result');
            $table->string('normalized_result')->nullable();
            $table->string('combination_name')->nullable()->index();
            $table->unsignedInteger('roll_index')->nullable();
            $table->string('client_seed')->nullable();
            $table->string('server_seed')->nullable();
            $table->string('server_hash')->nullable();
            $table->timestamp('rolled_at')->index();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('game_session_id');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dice_rolls');
    }
};
