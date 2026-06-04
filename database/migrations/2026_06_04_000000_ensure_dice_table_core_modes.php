<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $gameId = DB::table('games')->where('code', 'dice-table')->value('id');

        if (! $gameId) {
            return;
        }

        $now = now();

        foreach ([
            'dice_poker' => [
                'name' => 'Dice Poker',
                'description' => 'Poker-dice hand ranking mode.',
                'min_players' => 1,
                'max_players' => 4,
            ],
            'dice_score' => [
                'name' => 'Dice Score',
                'description' => 'Category scoring with poker dice.',
                'min_players' => 1,
                'max_players' => 4,
            ],
            'free_roll' => [
                'name' => 'Free Roll',
                'description' => 'Free sandbox rolls for numeric, poker, and Fate/Fudge dice.',
                'min_players' => 1,
                'max_players' => 1,
            ],
        ] as $code => $mode) {
            $attributes = [
                ...$mode,
                'is_active' => true,
                'updated_at' => $now,
            ];

            $exists = DB::table('game_modes')
                ->where('game_id', $gameId)
                ->where('code', $code)
                ->exists();

            if ($exists) {
                DB::table('game_modes')
                    ->where('game_id', $gameId)
                    ->where('code', $code)
                    ->update($attributes);

                continue;
            }

            DB::table('game_modes')->insert([
                'game_id' => $gameId,
                'code' => $code,
                ...$attributes,
                'settings' => null,
                'created_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        //
    }
};
