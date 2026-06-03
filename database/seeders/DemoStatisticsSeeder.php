<?php

namespace Database\Seeders;

use App\Models\ClientActivityLog;
use App\Models\DiceRoll;
use App\Models\Game;
use App\Models\GameEvent;
use App\Models\GameMode;
use App\Models\GameParticipant;
use App\Models\GameSession;
use App\Models\PlayerProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DemoStatisticsSeeder extends Seeder
{
    public function run(): void
    {
        $game = Game::query()->firstOrCreate(
            ['code' => 'dice-table'],
            [
                'name' => 'Dice Table',
                'description' => 'Poker dice table game.',
                'is_active' => true,
            ],
        );

        $mode = GameMode::query()->firstOrCreate(
            [
                'game_id' => $game->id,
                'code' => 'solo-test',
            ],
            [
                'name' => 'Solo Test',
                'min_players' => 1,
                'max_players' => 1,
                'is_active' => true,
            ],
        );

        DiceRoll::query()->where('metadata->demo_seed', 'statistics')->delete();
        GameSession::query()->where('metadata->demo_seed', 'statistics')->delete();

        if (Schema::hasTable('client_activity_logs')) {
            ClientActivityLog::query()->where('metadata->demo_seed', 'statistics')->delete();
        }

        $users = $this->demoUsers();
        $countries = ['ES', 'US', 'MX', 'AR', 'FR', 'DE'];
        $statuses = [
            GameSession::STATUS_FINISHED,
            GameSession::STATUS_ACTIVE,
            GameSession::STATUS_WAITING,
            GameSession::STATUS_FINISHED,
            GameSession::STATUS_CANCELLED,
            GameSession::STATUS_FINISHED,
        ];

        foreach ($users as $index => $user) {
            PlayerProfile::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'display_name' => "Demo Player " . ($index + 1),
                    'country' => $countries[$index % count($countries)],
                    'language' => $index % 2 === 0 ? 'es' : 'en',
                    'total_games_played' => 10 + $index,
                    'total_games_won' => 3 + ($index % 4),
                    'total_games_lost' => 2 + ($index % 3),
                    'total_games_drawn' => $index % 2,
                    'metadata' => [
                        'is_demo' => true,
                        'demo_seed' => 'statistics',
                    ],
                ],
            );
        }

        for ($day = 0; $day < 24; $day++) {
            $startedAt = now()->subDays(23 - $day)->setTime(11 + ($day % 8), ($day * 7) % 60);
            $status = $statuses[$day % count($statuses)];
            $creator = $users[$day % $users->count()];

            $session = GameSession::query()->create([
                'game_id' => $game->id,
                'game_mode_id' => $mode->id,
                'status' => $status,
                'created_by_user_id' => $creator->id,
                'winner_user_id' => $status === GameSession::STATUS_FINISHED ? $users[($day + 1) % $users->count()]->id : null,
                'started_at' => $startedAt,
                'finished_at' => $status === GameSession::STATUS_FINISHED ? $startedAt->copy()->addMinutes(18 + $day) : null,
                'last_activity_at' => $startedAt->copy()->addMinutes(24 + $day),
                'settings' => ['demo' => true],
                'result_summary' => $status === GameSession::STATUS_FINISHED ? ['is_demo' => true, 'rounds' => 3 + ($day % 5)] : null,
                'metadata' => [
                    'is_demo' => true,
                    'demo_seed' => 'statistics',
                ],
                'created_at' => $startedAt,
                'updated_at' => $startedAt->copy()->addMinutes(24 + $day),
            ]);

            $participants = $this->participantsForSession($session, $users, $day, $startedAt);
            $this->rollsForSession($session, $game, $participants, $day, $startedAt);

            GameEvent::query()->create([
                'game_session_id' => $session->id,
                'game_participant_id' => $participants->first()?->id,
                'user_id' => $creator->id,
                'event_type' => 'demo',
                'event_name' => 'demo_statistics_session',
                'payload' => [
                    'is_demo' => true,
                    'demo_seed' => 'statistics',
                    'status' => $status,
                ],
                'occurred_at' => $startedAt,
            ]);
        }

        if (Schema::hasColumn('dice_rolls', 'game_id')) {
            $this->standaloneRolls($game, $users);
        }
    }

    private function demoUsers()
    {
        return collect(range(1, 6))->map(fn (int $index): User => User::query()->updateOrCreate(
            ['email' => "demo-stats-{$index}@example.test"],
            [
                'name' => "Demo Stats {$index}",
                'password' => 'password',
                'is_admin' => false,
                'is_blocked' => false,
                'last_seen_at' => now()->subMinutes($index * 3),
            ],
        ));
    }

    private function participantsForSession(GameSession $session, $users, int $day, mixed $startedAt)
    {
        $count = 1 + ($day % 4);

        return collect(range(0, $count - 1))->map(function (int $offset) use ($session, $users, $startedAt): GameParticipant {
            $user = $users[$offset % $users->count()];

            return GameParticipant::query()->create([
                'game_session_id' => $session->id,
                'user_id' => $user->id,
                'player_number' => $offset + 1,
                'status' => GameParticipant::STATUS_PLAYING,
                'score' => 20 + ($offset * 5),
                'joined_at' => $startedAt->copy()->addMinutes($offset),
                'metadata' => [
                    'is_demo' => true,
                    'demo_seed' => 'statistics',
                ],
            ]);
        });
    }

    private function rollsForSession(GameSession $session, Game $game, $participants, int $day, mixed $startedAt): void
    {
        $rolls = 3 + ($day % 8);

        for ($index = 1; $index <= $rolls; $index++) {
            $participant = $participants[($index - 1) % $participants->count()];
            $rolledAt = $startedAt->copy()->addMinutes($index * 3);
            $combo = $this->combinationFor($day + $index);
            $isNumeric = $index % 4 === 0;
            $result = $isNumeric ? [($index % 12) + 1, (($index + $day) % 12) + 1] : $combo['result'];

            $roll = DiceRoll::query()->create([
                ...(Schema::hasColumn('dice_rolls', 'game_id') ? ['game_id' => $game->id] : []),
                'game_session_id' => $session->id,
                'game_participant_id' => $participant->id,
                'user_id' => $participant->user_id,
                'dice_count' => $isNumeric ? 2 : 5,
                'dice_sides' => $isNumeric ? 12 : 6,
                'dice_type' => $isNumeric ? 'standard' : 'poker',
                'result' => $result,
                'interpreted_results' => $isNumeric ? null : $result,
                'normalized_result' => implode(',', $result),
                'combination_name' => $isNumeric ? null : $combo['name'],
                'roll_index' => $index,
                'client_seed' => 'demo-statistics',
                'server_seed' => 'demo-statistics',
                'server_hash' => hash('sha256', 'demo-statistics-' . $session->id . '-' . $index),
                'rolled_at' => $rolledAt,
                'metadata' => [
                    'is_demo' => true,
                    'demo_seed' => 'statistics',
                    'source' => 'DemoStatisticsSeeder',
                ],
                'created_at' => $rolledAt,
                'updated_at' => $rolledAt,
            ]);

            $this->recordClientActivity($game, $session, $participant->user, $roll, '/api/v1/dice-table/sessions/demo/roll');
        }
    }

    private function standaloneRolls(Game $game, $users): void
    {
        for ($index = 1; $index <= 18; $index++) {
            $user = $users[($index - 1) % $users->count()];
            $rolledAt = now()->subDays(18 - $index)->setTime(18, ($index * 3) % 60);
            $combo = $this->combinationFor($index);
            $isNumeric = $index % 3 === 0;
            $result = $isNumeric ? [($index % 20) + 1, (($index * 2) % 20) + 1, (($index * 3) % 20) + 1] : $combo['result'];

            $roll = DiceRoll::query()->create([
                'game_id' => $game->id,
                'game_session_id' => null,
                'game_participant_id' => null,
                'user_id' => $user->id,
                'dice_count' => $isNumeric ? 3 : 5,
                'dice_sides' => $isNumeric ? 20 : 6,
                'dice_type' => $isNumeric ? 'standard' : 'poker',
                'result' => $result,
                'interpreted_results' => $isNumeric ? null : $result,
                'normalized_result' => implode(',', $result),
                'combination_name' => $isNumeric ? null : $combo['name'],
                'client_seed' => 'demo-statistics-standalone',
                'server_seed' => 'demo-statistics-standalone',
                'server_hash' => hash('sha256', 'demo-statistics-standalone-' . $index),
                'rolled_at' => $rolledAt,
                'metadata' => [
                    'is_demo' => true,
                    'demo_seed' => 'statistics',
                    'source' => 'DemoStatisticsSeeder',
                    'standalone' => true,
                ],
                'created_at' => $rolledAt,
                'updated_at' => $rolledAt,
            ]);

            $this->recordClientActivity($game, null, $user, $roll, '/api/v1/dice/roll');
        }
    }

    private function recordClientActivity(Game $game, ?GameSession $session, ?User $user, DiceRoll $roll, string $endpoint): void
    {
        if (! Schema::hasTable('client_activity_logs')) {
            return;
        }

        ClientActivityLog::query()->create([
            'user_id' => $user?->id,
            'game_id' => $game->id,
            'game_session_id' => $session?->id,
            'client' => 'demo-godot',
            'game_code' => $game->code,
            'app_version' => 'demo-0.1.0',
            'request_id' => (string) Str::uuid(),
            'endpoint' => $endpoint,
            'method' => 'POST',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'DemoStatisticsSeeder',
            'status_code' => 201,
            'is_test' => true,
            'occurred_at' => $roll->rolled_at,
            'metadata' => [
                'is_demo' => true,
                'demo_seed' => 'statistics',
                'roll_uuid' => $roll->roll_uuid,
            ],
        ]);

        ClientActivityLog::query()->create([
            'user_id' => $user?->id,
            'game_id' => $game->id,
            'game_session_id' => $session?->id,
            'client' => 'demo-godot',
            'game_code' => $game->code,
            'app_version' => 'demo-0.1.0',
            'request_id' => (string) Str::uuid(),
            'endpoint' => '/api/v1/me/ping',
            'method' => 'POST',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'DemoStatisticsSeeder',
            'status_code' => 200,
            'is_test' => true,
            'occurred_at' => $roll->rolled_at->copy()->subMinute(),
            'metadata' => [
                'is_demo' => true,
                'demo_seed' => 'statistics',
                'source' => 'DemoStatisticsSeeder',
            ],
        ]);
    }

    private function combinationFor(int $index): array
    {
        $combinations = [
            ['name' => 'pair', 'result' => [2, 2, 1, 4, 6]],
            ['name' => 'two_pair', 'result' => [3, 3, 5, 5, 1]],
            ['name' => 'three_of_a_kind', 'result' => [4, 4, 4, 2, 6]],
            ['name' => 'straight', 'result' => [1, 2, 3, 4, 5]],
            ['name' => 'full_house', 'result' => [6, 6, 6, 1, 1]],
            ['name' => 'four_of_a_kind', 'result' => [5, 5, 5, 5, 2]],
            ['name' => 'five_of_a_kind', 'result' => [1, 1, 1, 1, 1]],
            ['name' => 'high_card', 'result' => [1, 3, 4, 5, 6]],
        ];

        return $combinations[$index % count($combinations)];
    }
}
