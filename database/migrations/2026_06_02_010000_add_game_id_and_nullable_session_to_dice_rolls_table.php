<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dice_rolls', function (Blueprint $table): void {
            if (! Schema::hasColumn('dice_rolls', 'game_id')) {
                $table->foreignId('game_id')->nullable()->after('id')->constrained()->nullOnDelete();
            }

            $table->dropForeign(['game_session_id']);
            $table->unsignedBigInteger('game_session_id')->nullable()->change();
            $table->foreign('game_session_id')->references('id')->on('game_sessions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('dice_rolls', function (Blueprint $table): void {
            $table->dropForeign(['game_session_id']);
            $table->unsignedBigInteger('game_session_id')->nullable(false)->change();
            $table->foreign('game_session_id')->references('id')->on('game_sessions')->cascadeOnDelete();

            if (Schema::hasColumn('dice_rolls', 'game_id')) {
                $table->dropConstrainedForeignId('game_id');
            }
        });
    }
};
