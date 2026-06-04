<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\PlayerProfile;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'password' => 'password',
                'is_admin' => true,
                'is_blocked' => false,
            ],
        );

        PlayerProfile::query()->updateOrCreate(
            ['user_id' => $admin->id],
            [
                'display_name' => $admin->name,
                'language' => 'en',
            ],
        );

        $diceTable = Game::query()->updateOrCreate(
            ['code' => 'dice-table'],
            [
                'name' => 'Dice Table',
                'description' => 'Multi-game dice table.',
                'is_active' => true,
            ],
        );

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
            $diceTable->modes()->updateOrCreate(
                ['code' => $code],
                [
                    ...$mode,
                    'is_active' => true,
                ],
            );
        }

        $diceTable->modes()->updateOrCreate(
            ['code' => 'solo-test'],
            [
                'name' => 'Solo Test',
                'min_players' => 1,
                'max_players' => 1,
                'is_active' => true,
            ],
        );

        $diceTable->modes()->updateOrCreate(
            ['code' => 'friendly-match'],
            [
                'name' => 'Friendly Match',
                'min_players' => 2,
                'max_players' => 2,
                'is_active' => true,
            ],
        );

        $diceTable->modes()->updateOrCreate(
            ['code' => 'private-room'],
            [
                'name' => 'Private Room',
                'min_players' => 2,
                'max_players' => 8,
                'is_active' => true,
            ],
        );
    }
}
