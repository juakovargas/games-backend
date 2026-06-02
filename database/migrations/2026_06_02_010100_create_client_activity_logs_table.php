<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('client')->nullable()->index();
            $table->string('game_code')->nullable()->index();
            $table->string('app_version')->nullable();
            $table->string('request_id', 100)->nullable()->index();
            $table->string('endpoint')->nullable()->index();
            $table->string('method', 12)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->unsignedSmallInteger('status_code')->nullable()->index();
            $table->boolean('is_test')->default(false)->index();
            $table->timestamp('occurred_at')->index();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['occurred_at', 'endpoint']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_activity_logs');
    }
};
