<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GameMode;
use App\Models\GameParticipant;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DiceRollApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_standalone_fate_roll_returns_symbolic_interpreted_results_and_total(): void
    {
        $this->authenticate();
        $this->createDiceTableGame();

        $response = $this->postJson('/api/v1/dice/roll', [
            'game_mode_code' => 'free_roll',
            'dice_type' => 'fate',
            'dice_profile_code' => 'fate_fudge_minus_blank_plus',
            'dice_count' => 4,
            'dice_sides' => 3,
            'roll_context' => 'free_roll',
            'is_free_roll' => true,
            'metadata' => [
                'screen' => 'free_dice_roller',
            ],
        ], $this->apiHeaders());

        $response->assertCreated()->assertJsonPath('success', true);

        $roll = $response->json('data');

        $this->assertSame('fate', $roll['dice_type']);
        $this->assertSame('fate_fudge_minus_blank_plus', $roll['dice_profile_code']);
        $this->assertSame(4, $roll['dice_count']);
        $this->assertSame(3, $roll['dice_sides']);
        $this->assertSame('free_roll', $roll['roll_context']);
        $this->assertTrue($roll['is_free_roll']);
        $this->assertSame(array_sum($roll['result']), $roll['total']);
        $this->assertSame(implode(',', $roll['interpreted_results']), $roll['normalized_result']);
        $this->assertStringStartsWith('Fate total ', $roll['readable_summary']);

        foreach ($roll['result'] as $index => $value) {
            $this->assertContains($value, [-1, 0, 1]);
            $this->assertSame($this->fateSymbol($value), $roll['interpreted_results'][$index]);
        }
    }

    public function test_standalone_numeric_d20_roll_returns_interpreted_strings_and_total(): void
    {
        $this->authenticate();
        $this->createDiceTableGame();

        $response = $this->postJson('/api/v1/dice/roll', [
            'game_mode_code' => 'free_roll',
            'dice_type' => 'numeric',
            'dice_profile_code' => 'standard_d20',
            'dice_count' => 3,
            'dice_sides' => 20,
            'roll_context' => 'free_roll',
            'is_free_roll' => true,
        ], $this->apiHeaders());

        $response->assertCreated()->assertJsonPath('success', true);

        $roll = $response->json('data');

        $this->assertSame('numeric', $roll['dice_type']);
        $this->assertSame('standard_d20', $roll['dice_profile_code']);
        $this->assertSame(3, $roll['dice_count']);
        $this->assertSame(20, $roll['dice_sides']);
        $this->assertSame(array_sum($roll['result']), $roll['total']);
        $this->assertSame(array_map('strval', $roll['result']), $roll['interpreted_results']);

        foreach ($roll['result'] as $value) {
            $this->assertGreaterThanOrEqual(1, $value);
            $this->assertLessThanOrEqual(20, $value);
        }
    }

    public function test_poker_roll_still_returns_faces_and_combination(): void
    {
        $this->authenticate();
        $this->createDiceTableGame();

        $response = $this->postJson('/api/v1/dice/roll', [
            'game_mode_code' => 'dice_poker',
            'dice_type' => 'poker',
            'dice_profile_code' => 'poker_faces_a_k_q_j_10_9',
            'dice_count' => 5,
            'dice_sides' => 6,
            'roll_context' => 'turn_roll',
            'is_free_roll' => false,
        ], $this->apiHeaders());

        $response->assertCreated()->assertJsonPath('success', true);

        $roll = $response->json('data');

        $this->assertSame('poker', $roll['dice_type']);
        $this->assertSame('poker_faces_a_k_q_j_10_9', $roll['dice_profile_code']);
        $this->assertSame(5, $roll['dice_count']);
        $this->assertSame(6, $roll['dice_sides']);
        $this->assertNotNull($roll['combination_name']);

        foreach ($roll['result'] as $index => $value) {
            $this->assertGreaterThanOrEqual(1, $value);
            $this->assertLessThanOrEqual(6, $value);
            $this->assertContains($roll['interpreted_results'][$index], ['9', '10', 'J', 'Q', 'K', 'A']);
        }
    }

    public function test_dice_table_session_roll_endpoint_supports_fate_rolls(): void
    {
        $user = $this->authenticate();
        $game = $this->createDiceTableGame();
        $mode = GameMode::factory()->for($game)->create([
            'code' => 'free_roll',
            'name' => 'Free Roll',
            'is_active' => true,
        ]);
        $session = GameSession::factory()
            ->for($game)
            ->for($mode, 'mode')
            ->for($user, 'creator')
            ->create([
                'status' => GameSession::STATUS_WAITING,
            ]);
        GameParticipant::factory()
            ->for($session, 'session')
            ->for($user)
            ->create();

        $response = $this->postJson("/api/v1/dice-table/sessions/{$session->uuid}/roll", [
            'game_mode_code' => 'free_roll',
            'dice_type' => 'fate',
            'dice_profile_code' => 'fate_fudge_minus_blank_plus',
            'dice_count' => 4,
            'dice_sides' => 3,
            'roll_context' => 'free_roll',
            'is_free_roll' => true,
        ], $this->apiHeaders());

        $response->assertCreated()->assertJsonPath('success', true);

        $roll = $response->json('data');

        $this->assertSame($session->id, $roll['game_session_id']);
        $this->assertSame('fate', $roll['dice_type']);
        $this->assertSame(3, $roll['dice_sides']);
        $this->assertSame(array_sum($roll['result']), $roll['total']);
    }

    public function test_fate_roll_rejects_non_three_sided_payloads(): void
    {
        $this->authenticate();
        $this->createDiceTableGame();

        $response = $this->postJson('/api/v1/dice/roll', [
            'game_mode_code' => 'free_roll',
            'dice_type' => 'fate',
            'dice_profile_code' => 'fate_fudge_minus_blank_plus',
            'dice_count' => 4,
            'dice_sides' => 6,
            'roll_context' => 'free_roll',
            'is_free_roll' => true,
        ], $this->apiHeaders());

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['sides']);
    }

    private function authenticate(): User
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        return $user;
    }

    private function createDiceTableGame(): Game
    {
        return Game::factory()->create([
            'code' => 'dice-table',
            'name' => 'Dice Table',
            'description' => 'Multi-game dice table.',
            'is_active' => true,
        ]);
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

    private function fateSymbol(int $value): string
    {
        return [
            -1 => '-',
            0 => '0',
            1 => '+',
        ][$value];
    }
}
