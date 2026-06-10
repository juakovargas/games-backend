<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GameMode;
use App\Models\User;
use App\Services\GameRooms\GameRoomService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentGameRoomResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_render_room_list_and_detail_pages(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_blocked' => false,
        ]);
        $game = Game::factory()->create([
            'code' => 'dice-table',
            'name' => 'Dice Table',
        ]);
        GameMode::factory()->for($game)->create([
            'code' => 'dice_poker',
            'name' => 'Dice Poker',
            'min_players' => 2,
            'max_players' => 2,
        ]);
        $room = app(GameRoomService::class)->create($admin, [
            'game_code' => 'dice-table',
            'game_mode_code' => 'dice_poker',
            'visibility' => 'private',
            'player_count' => 2,
        ])['room'];

        $this->actingAs($admin)
            ->get('/admin/game-rooms')
            ->assertOk()
            ->assertSee('Game rooms')
            ->assertSee($room->room_code);

        $this->actingAs($admin)
            ->get("/admin/game-rooms/{$room->id}")
            ->assertOk()
            ->assertSee($room->room_code)
            ->assertSee('Participants')
            ->assertSee('States')
            ->assertSee('Actions');
    }
}
