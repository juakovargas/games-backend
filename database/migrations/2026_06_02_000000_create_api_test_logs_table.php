<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_test_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('game_id')->nullable()->constrained()->nullOnDelete();
            $table->string('endpoint_key')->index();
            $table->string('method', 10);
            $table->text('url');
            $table->json('request_headers')->nullable();
            $table->json('request_body')->nullable();
            $table->unsignedSmallInteger('response_status')->nullable()->index();
            $table->json('response_body')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->boolean('is_test')->default(true)->index();
            $table->timestamp('executed_at')->index();
            $table->timestamps();

            $table->index(['game_id', 'executed_at']);
            $table->index(['endpoint_key', 'executed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_test_logs');
    }
};
