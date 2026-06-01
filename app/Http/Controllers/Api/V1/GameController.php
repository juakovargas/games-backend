<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\GameModeResource;
use App\Http\Resources\Api\V1\GameResource;
use App\Models\Game;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class GameController extends Controller
{
    use ApiResponse;

    public function index(): JsonResponse
    {
        $games = Game::query()
            ->where('is_active', true)
            ->with(['modes' => fn ($query) => $query->where('is_active', true)->orderBy('name')])
            ->orderBy('name')
            ->get();

        return $this->success(GameResource::collection($games));
    }

    public function show(Game $game): JsonResponse
    {
        abort_unless($game->is_active, 404);

        return $this->success(new GameResource(
            $game->load(['modes' => fn ($query) => $query->where('is_active', true)->orderBy('name')]),
        ));
    }

    public function modes(Game $game): JsonResponse
    {
        abort_unless($game->is_active, 404);

        return $this->success(GameModeResource::collection(
            $game->modes()->where('is_active', true)->orderBy('name')->get(),
        ));
    }
}
