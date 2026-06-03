<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dice_rolls', function (Blueprint $table): void {
            if (! Schema::hasColumn('dice_rolls', 'game_mode_code')) {
                $table->string('game_mode_code', 80)->nullable()->after('game_id');
            }

            if (! Schema::hasColumn('dice_rolls', 'dice_profile_code')) {
                $table->string('dice_profile_code', 80)->nullable()->after('dice_type');
            }

            if (! Schema::hasColumn('dice_rolls', 'roll_context')) {
                $table->string('roll_context', 80)->nullable()->after('dice_profile_code');
            }

            if (! Schema::hasColumn('dice_rolls', 'turn_index')) {
                $table->unsignedSmallInteger('turn_index')->nullable()->after('roll_index');
            }

            if (! Schema::hasColumn('dice_rolls', 'round_index')) {
                $table->unsignedSmallInteger('round_index')->nullable()->after('turn_index');
            }

            if (! Schema::hasColumn('dice_rolls', 'is_free_roll')) {
                $table->boolean('is_free_roll')->default(false)->after('round_index');
            }

            $table->index('game_mode_code');
            $table->index('dice_type');
            $table->index('dice_profile_code');
            $table->index('roll_context');
            $table->index(['game_mode_code', 'rolled_at']);
            $table->index(['dice_type', 'rolled_at']);
        });

        $this->backfillGameModeFromSessions();
        $this->backfillLegacyDiceTablePokerRolls();
        $this->backfillStandaloneFreeRolls();
    }

    public function down(): void
    {
        Schema::table('dice_rolls', function (Blueprint $table): void {
            $table->dropIndex(['game_mode_code', 'rolled_at']);
            $table->dropIndex(['dice_type', 'rolled_at']);
            $table->dropIndex(['roll_context']);
            $table->dropIndex(['dice_profile_code']);
            $table->dropIndex(['dice_type']);
            $table->dropIndex(['game_mode_code']);

            $table->dropColumn([
                'game_mode_code',
                'dice_profile_code',
                'roll_context',
                'turn_index',
                'round_index',
                'is_free_roll',
            ]);
        });
    }

    private function backfillGameModeFromSessions(): void
    {
        DB::table('dice_rolls')
            ->join('game_sessions', 'game_sessions.id', '=', 'dice_rolls.game_session_id')
            ->join('game_modes', 'game_modes.id', '=', 'game_sessions.game_mode_id')
            ->whereNull('dice_rolls.game_mode_code')
            ->orderBy('dice_rolls.id')
            ->select('dice_rolls.id', 'game_modes.code')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('dice_rolls')
                        ->where('id', $row->id)
                        ->update(['game_mode_code' => $row->code]);
                }
            }, 'dice_rolls.id', 'id');
    }

    private function backfillLegacyDiceTablePokerRolls(): void
    {
        $query = DB::table('dice_rolls')
            ->leftJoin('games as direct_games', 'direct_games.id', '=', 'dice_rolls.game_id')
            ->leftJoin('game_sessions', 'game_sessions.id', '=', 'dice_rolls.game_session_id')
            ->leftJoin('games as session_games', 'session_games.id', '=', 'game_sessions.game_id')
            ->whereNull('dice_rolls.game_mode_code')
            ->where('dice_rolls.dice_type', 'poker')
            ->whereNotNull('dice_rolls.combination_name')
            ->where(function ($query): void {
                $query
                    ->where('direct_games.code', 'dice-table')
                    ->orWhere('session_games.code', 'dice-table');
            })
            ->orderBy('dice_rolls.id')
            ->select('dice_rolls.id');

        $query->chunkById(500, function ($rows): void {
            DB::table('dice_rolls')
                ->whereIn('id', $rows->pluck('id')->all())
                ->update(['game_mode_code' => 'dice_poker']);
        }, 'dice_rolls.id', 'id');
    }

    private function backfillStandaloneFreeRolls(): void
    {
        DB::table('dice_rolls')
            ->whereNull('game_session_id')
            ->whereNull('game_mode_code')
            ->where('metadata->standalone', true)
            ->orderBy('id')
            ->select('id')
            ->chunkById(500, function ($rows): void {
                DB::table('dice_rolls')
                    ->whereIn('id', $rows->pluck('id')->all())
                    ->update([
                        'game_mode_code' => 'free_roll',
                        'roll_context' => 'free_roll',
                        'is_free_roll' => true,
                    ]);
            });
    }
};
