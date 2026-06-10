<?php

namespace Tests\Feature;

use App\Models\DiceRoll;
use App\Models\Game;
use App\Models\GameMode;
use App\Models\GameRoomAction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DiceTableOnlineRoomApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_players_can_create_join_poll_and_play_a_dice_poker_turn(): void
    {
        [$host, $guest] = $this->createPlayersAndMode();

        Sanctum::actingAs($host);
        $create = $this->postJson('/api/v1/game-rooms', [
            'game_code' => 'dice-table',
            'game_mode_code' => 'dice_poker',
            'visibility' => 'private',
            'player_count' => 2,
            'rules' => [
                'rounds' => 1,
                'timer_seconds' => 0,
                'ai_allowed' => false,
            ],
            'metadata' => [
                'client' => 'godot',
                'screen' => 'rooms',
            ],
        ], $this->apiHeaders());

        $create->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.player_slot', 1)
            ->assertJsonPath('data.status', 'waiting');

        $roomCode = $create->json('data.room_code');
        $roomUuid = $create->json('data.room_uuid');
        $sessionUuid = $create->json('data.session_uuid');
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{6}$/', $roomCode);

        Sanctum::actingAs($guest);
        $join = $this->postJson("/api/v1/game-rooms/{$roomCode}/join", [
            'display_name' => 'Guest Player',
            'metadata' => ['client' => 'godot'],
        ], $this->apiHeaders());

        $join->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.player_slot', 2)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.state.current_player_slot', 1);
        $this->assertContains('roll', $join->json('data.state.allowed_actions'));

        Sanctum::actingAs(User::factory()->create());
        $this->getJson(
            "/api/v1/game-rooms/{$roomUuid}/state",
            $this->apiHeaders(),
        )->assertForbidden()
            ->assertJsonPath('message', 'You are not a participant in this room.');

        Sanctum::actingAs($host);
        $state = $this->getJson(
            "/api/v1/game-rooms/{$roomUuid}/state",
            $this->apiHeaders(),
        );
        $state->assertOk()
            ->assertJsonPath('data.state.current_player_slot', 1)
            ->assertJsonPath('data.state.roll_index', 0);

        $rollClientId = (string) Str::uuid();
        $roll = $this->postJson("/api/v1/game-rooms/{$roomUuid}/actions", [
            'action' => 'roll',
            'player_slot' => 1,
            'locked_indices' => [],
            'metadata' => ['client_action_id' => $rollClientId],
        ], $this->apiHeaders());

        $roll->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.idempotent_replay', false)
            ->assertJsonPath('data.state.roll_index', 1);
        $this->assertNotContains('-', $roll->json('data.state.dice'));
        $this->assertDatabaseCount('dice_rolls', 1);

        Sanctum::actingAs($guest);
        $outOfTurn = $this->postJson("/api/v1/game-rooms/{$roomUuid}/actions", [
            'action' => 'roll',
            'player_slot' => 2,
            'locked_indices' => [],
            'metadata' => ['client_action_id' => (string) Str::uuid()],
        ], $this->apiHeaders());
        $outOfTurn->assertUnprocessable()
            ->assertJsonValidationErrors(['player_slot']);
        $this->assertDatabaseHas('game_room_actions', [
            'user_id' => $guest->id,
            'action' => 'roll',
            'action_status' => GameRoomAction::STATUS_REJECTED,
        ]);

        Sanctum::actingAs($host);
        $lock = $this->postJson("/api/v1/game-rooms/{$roomUuid}/actions", [
            'action' => 'lock_dice',
            'player_slot' => 1,
            'locked_indices' => [0, 2],
            'metadata' => ['client_action_id' => (string) Str::uuid()],
        ], $this->apiHeaders());
        $lock->assertOk()
            ->assertJsonPath('data.state.locked_indices.0', 0)
            ->assertJsonPath('data.state.locked_indices.1', 2);

        $stand = $this->postJson("/api/v1/game-rooms/{$roomUuid}/actions", [
            'action' => 'stand',
            'player_slot' => 1,
            'metadata' => ['client_action_id' => (string) Str::uuid()],
        ], $this->apiHeaders());
        $stand->assertOk()
            ->assertJsonPath('data.state.current_player_slot', 2)
            ->assertJsonPath('data.state.roll_index', 0);
        $this->assertNotNull($stand->json('data.state.players.0.last_hand'));

        Sanctum::actingAs($guest);
        $guestRoll = $this->postJson("/api/v1/game-rooms/{$roomUuid}/actions", [
            'action' => 'roll',
            'player_slot' => 2,
            'locked_indices' => [],
            'metadata' => ['client_action_id' => (string) Str::uuid()],
        ], $this->apiHeaders());
        $guestRoll->assertOk()
            ->assertJsonPath('data.state.roll_index', 1);

        Sanctum::actingAs($host);
        $duplicate = $this->postJson("/api/v1/game-rooms/{$roomUuid}/actions", [
            'action' => 'roll',
            'player_slot' => 1,
            'locked_indices' => [],
            'metadata' => ['client_action_id' => $rollClientId],
        ], $this->apiHeaders());
        $duplicate->assertOk()
            ->assertJsonPath('data.idempotent_replay', true)
            ->assertJsonPath('data.state.roll_index', 1);

        $this->assertSame(2, DiceRoll::query()->count());
        $this->assertSame(
            1,
            GameRoomAction::query()
                ->where('user_id', $host->id)
                ->where('client_action_id', $rollClientId)
                ->where('action_status', GameRoomAction::STATUS_ACCEPTED)
                ->count(),
        );

        Sanctum::actingAs($guest);
        $finish = $this->postJson("/api/v1/game-rooms/{$roomUuid}/actions", [
            'action' => 'stand',
            'player_slot' => 2,
            'metadata' => ['client_action_id' => (string) Str::uuid()],
        ], $this->apiHeaders());
        $finish->assertOk()
            ->assertJsonPath('data.status', 'finished')
            ->assertJsonPath('data.state.status', 'finished');
        $this->assertDatabaseHas('game_rooms', [
            'room_code' => $roomCode,
            'status' => 'finished',
        ]);
        $this->assertDatabaseHas('game_sessions', [
            'uuid' => $sessionUuid,
            'status' => 'finished',
        ]);
    }

    public function test_unregistered_online_mode_returns_clear_validation_error(): void
    {
        $user = User::factory()->create();
        $game = Game::factory()->create([
            'code' => 'dice-table',
            'name' => 'Dice Table',
        ]);
        GameMode::factory()->for($game)->create([
            'code' => 'farkle',
            'name' => 'Farkle',
            'min_players' => 2,
            'max_players' => 4,
        ]);

        Sanctum::actingAs($user);
        $response = $this->postJson('/api/v1/game-rooms', [
            'game_code' => 'dice-table',
            'game_mode_code' => 'farkle',
            'visibility' => 'private',
            'player_count' => 2,
        ], $this->apiHeaders());

        $response->assertUnprocessable()
            ->assertJsonPath(
                'errors.game_mode_code.0',
                'Online rooms are not available for this game mode yet.',
            );
    }

    public function test_leave_endpoint_cancels_the_active_room_and_records_the_action(): void
    {
        [$host, $guest] = $this->createPlayersAndMode();

        Sanctum::actingAs($host);
        $create = $this->postJson('/api/v1/dice-table/rooms', [
            'game_code' => 'dice-table',
            'game_mode_code' => 'dice_poker',
            'visibility' => 'private',
            'player_count' => 2,
        ], $this->apiHeaders())->assertCreated();

        $roomCode = $create->json('data.room_code');
        $sessionUuid = $create->json('data.session_uuid');

        Sanctum::actingAs($guest);
        $this->postJson(
            "/api/v1/dice-table/rooms/{$roomCode}/join",
            [],
            $this->apiHeaders(),
        )->assertOk();

        Sanctum::actingAs($host);
        $this->postJson("/api/v1/dice-table/sessions/{$sessionUuid}/actions", [
            'action' => 'roll',
            'player_slot' => 1,
            'locked_indices' => [],
            'metadata' => ['client_action_id' => (string) Str::uuid()],
        ], $this->apiHeaders())
            ->assertOk()
            ->assertJsonPath('data.state.roll_index', 1);

        Sanctum::actingAs($guest);
        $leave = $this->postJson("/api/v1/dice-table/sessions/{$sessionUuid}/leave", [
            'player_slot' => 2,
            'metadata' => ['client_action_id' => (string) Str::uuid()],
        ], $this->apiHeaders());

        $leave->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.state.status', 'cancelled');

        $this->assertDatabaseHas('game_rooms', [
            'room_code' => $roomCode,
            'status' => 'abandoned',
        ]);
        $this->assertDatabaseHas('game_room_actions', [
            'user_id' => $guest->id,
            'action' => 'leave',
            'action_status' => GameRoomAction::STATUS_ACCEPTED,
        ]);
    }

    private function createPlayersAndMode(): array
    {
        $host = User::factory()->create(['name' => 'Host Player']);
        $guest = User::factory()->create(['name' => 'Guest Player']);
        $game = Game::factory()->create([
            'code' => 'dice-table',
            'name' => 'Dice Table',
        ]);
        GameMode::factory()->for($game)->create([
            'code' => 'dice_poker',
            'name' => 'Dice Poker',
            'min_players' => 2,
            'max_players' => 4,
        ]);

        return [$host, $guest];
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
