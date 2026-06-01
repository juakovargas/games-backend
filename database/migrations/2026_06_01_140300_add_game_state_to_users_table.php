<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('last_seen_at')->nullable()->after('password')->index();
            $table->foreignId('current_game_id')->nullable()->after('last_seen_at')->constrained('games')->nullOnDelete();
            $table->foreignId('current_session_id')->nullable()->after('current_game_id')->constrained('game_sessions')->nullOnDelete();
            $table->boolean('is_admin')->default(false)->after('current_session_id');
            $table->boolean('is_blocked')->default(false)->after('is_admin');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('current_session_id');
            $table->dropConstrainedForeignId('current_game_id');
            $table->dropColumn([
                'last_seen_at',
                'is_admin',
                'is_blocked',
            ]);
        });
    }
};
