<?php

namespace App\Services;

use App\Models\ClientActivityLog;
use App\Models\Game;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ClientActivityLogger
{
    public function record(
        Request $request,
        string $endpoint,
        ?int $statusCode = 200,
        array $metadata = [],
        ?User $user = null,
        ?Game $game = null,
        ?GameSession $session = null,
        bool $isTest = false,
    ): ?ClientActivityLog {
        if (! Schema::hasTable('client_activity_logs')) {
            return null;
        }

        $user ??= $request->user();
        $game ??= $this->resolveGame($request);
        $session ??= $this->resolveSession($request);

        if (! $game && $session?->game_id) {
            $game = $session->game;
        }

        return ClientActivityLog::query()->create([
            'user_id' => $user?->id,
            'game_id' => $game?->id,
            'game_session_id' => $session?->id,
            'client' => $request->header('X-Game-Client'),
            'game_code' => $game?->code ?? $this->gameHeader($request),
            'app_version' => $request->header('X-App-Version'),
            'request_id' => $request->header('X-Request-Id'),
            'endpoint' => $endpoint,
            'method' => $request->method(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status_code' => $statusCode,
            'is_test' => $isTest,
            'occurred_at' => now(),
            'metadata' => $metadata,
        ]);
    }

    public function resolveGame(Request $request): ?Game
    {
        $game = $request->input('game_code')
            ?? $request->input('current_game_code')
            ?? $this->gameHeader($request);

        if (filled($game)) {
            $query = Game::query();

            $resolved = is_numeric($game)
                ? $query->whereKey((int) $game)->first()
                : $query->where('code', $game)->first();

            if ($resolved) {
                return $resolved;
            }
        }

        $gameId = $request->input('game_id') ?? $request->input('current_game_id');

        return filled($gameId) ? Game::query()->whereKey($gameId)->first() : null;
    }

    public function resolveSession(Request $request): ?GameSession
    {
        $sessionUuid = $request->input('session_uuid') ?? $request->input('current_session_uuid');

        if (filled($sessionUuid)) {
            return GameSession::query()->with('game')->where('uuid', $sessionUuid)->first();
        }

        $sessionId = $request->input('session_id') ?? $request->input('current_session_id');

        return filled($sessionId) ? GameSession::query()->with('game')->whereKey($sessionId)->first() : null;
    }

    private function gameHeader(Request $request): ?string
    {
        return $request->header('X-Game-Id');
    }
}
