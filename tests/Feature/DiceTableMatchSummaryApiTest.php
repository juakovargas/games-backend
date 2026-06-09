<?php

namespace Tests\Feature;

use App\Models\DiceTableMatchPlayer;
use App\Models\DiceTableMatchSummary;
use App\Models\DiceTableUserStat;
use App\Models\Game;
use App\Models\GameMode;
use App\Models\PlayerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DiceTableMatchSummaryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_match_summary_submission_persists_rows_and_updates_stats(): void
    {
        $user = $this->authenticate();
        $this->createDiceTableGameWithPokerMode();

        $response = $this->postJson('/api/v1/dice-table/matches/summary', $this->matchSummaryPayload(), $this->apiHeaders());

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Match summary saved.')
            ->assertJsonPath('data.game_code', 'dice-table')
            ->assertJsonPath('data.game_mode_code', 'dice_poker')
            ->assertJsonPath('data.stats_updated', true);

        $this->assertDatabaseCount('dice_table_match_summaries', 1);
        $this->assertDatabaseCount('dice_table_match_players', 2);

        $summary = DiceTableMatchSummary::query()->firstOrFail();
        $this->assertSame($user->id, $summary->user_id);
        $this->assertSame('four_of_a_kind', $summary->best_hand_code);
        $this->assertSame(['K', 'K', 'K', 'K', '9'], $summary->best_hand_faces);
        $this->assertSame(1, $summary->hand_counts['four_of_a_kind']);

        $player = DiceTableMatchPlayer::query()->where('player_index', 1)->firstOrFail();
        $this->assertSame($user->id, $player->user_id);
        $this->assertFalse($player->is_ai);

        $stat = DiceTableUserStat::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(1, $stat->games_played);
        $this->assertSame(1, $stat->games_won);
        $this->assertSame(0, $stat->games_lost);
        $this->assertSame(1, $stat->vs_ai_games_played);
        $this->assertSame(1, $stat->vs_ai_games_won);
        $this->assertSame(6, $stat->total_rolls);
        $this->assertSame(11, $stat->server_rolls);
        $this->assertSame(1, $stat->local_fallback_rolls);
        $this->assertSame('four_of_a_kind', $stat->best_dice_poker_hand_code);
        $this->assertSame(7, $stat->best_dice_poker_hand_rank);
        $this->assertSame(3, $stat->hand_counts['pair']);

        $profile = PlayerProfile::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(1, $profile->total_games_played);
        $this->assertSame(1, $profile->total_games_won);

        $this->getJson('/api/v1/dice-table/me/stats', $this->apiHeaders())
            ->assertOk()
            ->assertJsonPath('data.games_played', 1)
            ->assertJsonPath('data.best_dice_poker_hand.code', 'four_of_a_kind')
            ->assertJsonPath('data.hand_counts.pair', 3);

        $this->getJson('/api/v1/dice-table/me/matches', $this->apiHeaders())
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.winner_player_index', 1)
            ->assertJsonPath('data.items.0.players.0.player_index', 1);

        $this->getJson('/api/v1/dice-table/stats/global', $this->apiHeaders())
            ->assertOk()
            ->assertJsonPath('data.total_matches', 1)
            ->assertJsonPath('data.total_dice_poker_matches', 1)
            ->assertJsonPath('data.total_vs_ai_matches', 1)
            ->assertJsonPath('data.total_players', 2)
            ->assertJsonPath('data.total_rolls_from_summaries', 11)
            ->assertJsonPath('data.global_best_hand.code', 'four_of_a_kind');

        $this->getJson('/api/v1/dice-table/stats/dice-poker/hands', $this->apiHeaders())
            ->assertOk()
            ->assertJsonPath('data.total_hands', 8)
            ->assertJsonPath('data.counts.four_of_a_kind', 1)
            ->assertJsonPath('data.percentages.pair', 37.5)
            ->assertJsonPath('data.best_hand_seen.code', 'four_of_a_kind');

        $this->getJson('/api/v1/dice-table/rankings?type=wins', $this->apiHeaders())
            ->assertOk()
            ->assertJsonPath('data.type', 'wins')
            ->assertJsonPath('data.items.0.rank', 1)
            ->assertJsonPath('data.items.0.user_id', $user->id)
            ->assertJsonPath('data.items.0.value', 1);
    }

    public function test_my_stats_returns_defaults_when_no_stats_row_exists(): void
    {
        $this->authenticate();

        $this->getJson('/api/v1/dice-table/me/stats', $this->apiHeaders())
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.games_played', 0)
            ->assertJsonPath('data.games_won', 0)
            ->assertJsonPath('data.total_rolls', 0)
            ->assertJsonPath('data.hand_counts.five_of_a_kind', 0);
    }

    public function test_match_summary_validation_errors_are_normalized(): void
    {
        $this->authenticate();

        $this->postJson('/api/v1/dice-table/matches/summary', [
            'game_code' => 'other-game',
            'game_mode_code' => 'dice_poker',
        ], $this->apiHeaders())
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Validation failed.')
            ->assertJsonValidationErrors(['game_code', 'players']);
    }

    public function test_match_summary_requires_authentication(): void
    {
        $this->postJson('/api/v1/dice-table/matches/summary', $this->matchSummaryPayload(), $this->apiHeaders())
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    private function authenticate(): User
    {
        $user = User::factory()->create([
            'name' => 'Joaquin',
        ]);

        Sanctum::actingAs($user);

        return $user;
    }

    private function createDiceTableGameWithPokerMode(): Game
    {
        $game = Game::factory()->create([
            'code' => 'dice-table',
            'name' => 'Dice Table',
            'is_active' => true,
        ]);

        GameMode::factory()->for($game)->create([
            'code' => 'dice_poker',
            'name' => 'Dice Poker',
            'is_active' => true,
        ]);

        return $game;
    }

    private function matchSummaryPayload(): array
    {
        return [
            'game_code' => 'dice-table',
            'game_mode_code' => 'dice_poker',
            'backend_session_uuid' => null,
            'play_mode' => 'vs_ai',
            'ai_difficulty' => 'normal',
            'started_at' => '2026-06-05T10:00:00Z',
            'finished_at' => '2026-06-05T10:05:00Z',
            'duration_seconds' => 300,
            'player_count' => 2,
            'winner_player_index' => 1,
            'winner_display_name' => 'Joaquin',
            'best_hand' => [
                'player_index' => 1,
                'hand_code' => 'four_of_a_kind',
                'hand_label' => 'Four of a kind',
                'faces' => ['K', 'K', 'K', 'K', '9'],
                'rank' => 7,
                'round' => 1,
            ],
            'hand_counts' => [
                'high_card' => 2,
                'pair' => 3,
                'two_pair' => 1,
                'three_of_a_kind' => 0,
                'straight' => 0,
                'full_house' => 1,
                'four_of_a_kind' => 1,
                'five_of_a_kind' => 0,
            ],
            'players' => [
                [
                    'player_index' => 1,
                    'display_name' => 'Joaquin',
                    'auth_provider' => 'guest',
                    'is_ai' => false,
                    'rounds_won' => 1,
                    'total_rolls' => 6,
                    'best_hand_code' => 'four_of_a_kind',
                    'best_hand_faces' => ['K', 'K', 'K', 'K', '9'],
                ],
                [
                    'player_index' => 2,
                    'display_name' => 'Bot',
                    'auth_provider' => 'ai',
                    'is_ai' => true,
                    'ai_difficulty' => 'normal',
                    'rounds_won' => 0,
                    'total_rolls' => 5,
                    'best_hand_code' => 'pair',
                    'best_hand_faces' => ['A', 'A', 'Q', 'J', '9'],
                ],
            ],
            'roll_source_summary' => [
                'server' => 7,
                'server_session' => 4,
                'local_fallback' => 1,
            ],
            'metadata' => [
                'client' => 'godot',
                'app_version' => '0.1.0',
            ],
        ];
    }

    private function apiHeaders(): array
    {
        return [
            'Accept' => 'application/json',
            'X-Game-Client' => 'godot',
            'X-Game-Id' => 'dice-table',
            'X-App-Version' => '0.1.0',
            'X-Request-Id' => (string) Str::uuid(),
        ];
    }
}
