<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\FinishGameSessionRequest;
use App\Http\Requests\Api\V1\StoreGameSessionRequest;
use App\Http\Resources\Api\V1\GameSessionResource;
use App\Models\Game;
use App\Models\GameEvent;
use App\Models\GameParticipant;
use App\Models\GameSession;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GameSessionController extends Controller
{
    use ApiResponse;

    public function store(StoreGameSessionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $game = Game::query()
            ->where('code', $data['game_code'])
            ->where('is_active', true)
            ->firstOrFail();

        $mode = null;
        if (filled($data['game_mode_code'] ?? null)) {
            $mode = $game->modes()
                ->where('code', $data['game_mode_code'])
                ->where('is_active', true)
                ->first();

            if (! $mode) {
                throw ValidationException::withMessages([
                    'game_mode_code' => ['The selected game mode is invalid.'],
                ]);
            }
        }

        $session = DB::transaction(function () use ($game, $mode, $user, $data): GameSession {
            $session = GameSession::query()->create([
                'game_id' => $game->id,
                'game_mode_id' => $mode?->id,
                'status' => GameSession::STATUS_WAITING,
                'created_by_user_id' => $user->id,
                'settings' => $data['settings'] ?? null,
                'metadata' => $data['metadata'] ?? null,
                'last_activity_at' => now(),
            ]);

            $participant = $session->participants()->create([
                'user_id' => $user->id,
                'player_number' => 1,
                'status' => GameParticipant::STATUS_JOINED,
                'joined_at' => now(),
            ]);

            $this->recordEvent($session, $participant, $user, 'session', 'session_created');

            $user->forceFill([
                'current_game_id' => $game->id,
                'current_session_id' => $session->id,
                'last_seen_at' => now(),
            ])->save();

            return $session;
        });

        return $this->success(new GameSessionResource($this->loadSession($session)), 'Session created.', 201);
    }

    public function show(string $uuid, Request $request): JsonResponse
    {
        $session = $this->findSession($uuid);
        $this->ensureParticipantOrCreator($session, $request->user());

        return $this->success(new GameSessionResource($session));
    }

    public function join(string $uuid, Request $request): JsonResponse
    {
        $session = $this->findSession($uuid);
        $user = $request->user();

        if (in_array($session->status, [GameSession::STATUS_FINISHED, GameSession::STATUS_CANCELLED], true)) {
            throw ValidationException::withMessages([
                'session' => ['This session is not joinable.'],
            ]);
        }

        $existingParticipant = $session->participants()->where('user_id', $user->id)->first();
        if ($existingParticipant && ! in_array($existingParticipant->status, [GameParticipant::STATUS_LEFT, GameParticipant::STATUS_DISCONNECTED], true)) {
            return $this->success(new GameSessionResource($this->loadSession($session)), 'Already joined session.');
        }

        $activeParticipants = $session->participants()
            ->whereNotIn('status', [GameParticipant::STATUS_LEFT, GameParticipant::STATUS_DISCONNECTED])
            ->count();

        $maxPlayers = $session->mode?->max_players ?? 2;
        if ($activeParticipants >= $maxPlayers) {
            throw ValidationException::withMessages([
                'session' => ['This session is full.'],
            ]);
        }

        DB::transaction(function () use ($session, $user): void {
            $participant = $session->participants()->where('user_id', $user->id)->first();

            if ($participant && ! in_array($participant->status, [GameParticipant::STATUS_LEFT, GameParticipant::STATUS_DISCONNECTED], true)) {
                return;
            }

            $participant ??= $session->participants()->make([
                'user_id' => $user->id,
                'player_number' => ((int) $session->participants()->max('player_number')) + 1,
            ]);

            $participant->fill([
                'status' => GameParticipant::STATUS_JOINED,
                'joined_at' => now(),
                'left_at' => null,
            ])->save();

            $session->forceFill(['last_activity_at' => now()])->save();
            $this->recordEvent($session, $participant, $user, 'participant', 'participant_joined');

            $user->forceFill([
                'current_game_id' => $session->game_id,
                'current_session_id' => $session->id,
                'last_seen_at' => now(),
            ])->save();
        });

        return $this->success(new GameSessionResource($this->loadSession($session->refresh())), 'Joined session.');
    }

    public function leave(string $uuid, Request $request): JsonResponse
    {
        $session = $this->findSession($uuid);
        $user = $request->user();
        $participant = $session->participants()->where('user_id', $user->id)->first();

        if (! $participant) {
            throw new AuthorizationException('You are not a participant in this session.');
        }

        $participant->forceFill([
            'status' => GameParticipant::STATUS_LEFT,
            'left_at' => now(),
        ])->save();

        $session->forceFill(['last_activity_at' => now()])->save();
        $this->recordEvent($session, $participant, $user, 'participant', 'participant_left');

        $user->forceFill([
            'current_session_id' => null,
            'last_seen_at' => now(),
        ])->save();

        return $this->success(new GameSessionResource($this->loadSession($session->refresh())), 'Left session.');
    }

    public function start(string $uuid, Request $request): JsonResponse
    {
        $session = $this->findSession($uuid);
        $user = $request->user();
        $this->ensureParticipantOrCreator($session, $user);

        if (in_array($session->status, [GameSession::STATUS_ACTIVE, GameSession::STATUS_FINISHED, GameSession::STATUS_CANCELLED], true)) {
            throw ValidationException::withMessages([
                'session' => ['This session cannot be started.'],
            ]);
        }

        DB::transaction(function () use ($session, $user): void {
            $session->forceFill([
                'status' => GameSession::STATUS_ACTIVE,
                'started_at' => $session->started_at ?? now(),
                'last_activity_at' => now(),
            ])->save();

            $session->participants()
                ->whereIn('status', [GameParticipant::STATUS_JOINED, GameParticipant::STATUS_READY])
                ->update(['status' => GameParticipant::STATUS_PLAYING]);

            $this->recordEvent($session, $session->participants()->where('user_id', $user->id)->first(), $user, 'session', 'session_started');
        });

        return $this->success(new GameSessionResource($this->loadSession($session->refresh())), 'Session started.');
    }

    public function finish(string $uuid, FinishGameSessionRequest $request): JsonResponse
    {
        $session = $this->findSession($uuid);
        $user = $request->user();
        $this->ensureParticipantOrCreator($session, $user);

        $data = $request->validated();

        if (filled($data['winner_user_id'] ?? null)) {
            $winnerIsParticipant = $session->participants()->where('user_id', $data['winner_user_id'])->exists();

            if (! $winnerIsParticipant) {
                throw ValidationException::withMessages([
                    'winner_user_id' => ['The winner must be a session participant.'],
                ]);
            }
        }

        DB::transaction(function () use ($session, $user, $data): void {
            $session->forceFill([
                'status' => GameSession::STATUS_FINISHED,
                'winner_user_id' => $data['winner_user_id'] ?? null,
                'finished_at' => now(),
                'last_activity_at' => now(),
                'result_summary' => $data['result_summary'] ?? null,
                'metadata' => $data['metadata'] ?? $session->metadata,
            ])->save();

            $session->participants()->update(['status' => GameParticipant::STATUS_FINISHED]);

            $this->recordEvent($session, $session->participants()->where('user_id', $user->id)->first(), $user, 'session', 'session_finished');
        });

        return $this->success(new GameSessionResource($this->loadSession($session->refresh())), 'Session finished.');
    }

    private function findSession(string $uuid): GameSession
    {
        return GameSession::query()
            ->where('uuid', $uuid)
            ->with(['game', 'mode', 'participants.user.playerProfile'])
            ->firstOrFail();
    }

    private function loadSession(GameSession $session): GameSession
    {
        return $session->load(['game', 'mode', 'participants.user.playerProfile']);
    }

    private function ensureParticipantOrCreator(GameSession $session, User $user): void
    {
        if ((int) $session->created_by_user_id === (int) $user->id) {
            return;
        }

        $isParticipant = $session->participants()
            ->where('user_id', $user->id)
            ->whereNotIn('status', [GameParticipant::STATUS_LEFT, GameParticipant::STATUS_DISCONNECTED])
            ->exists();

        if (! $isParticipant) {
            throw new AuthorizationException('You are not allowed to manage this session.');
        }
    }

    private function recordEvent(
        GameSession $session,
        ?GameParticipant $participant,
        User $user,
        string $type,
        string $name,
        ?array $payload = null,
    ): void {
        GameEvent::query()->create([
            'game_session_id' => $session->id,
            'game_participant_id' => $participant?->id,
            'user_id' => $user->id,
            'event_type' => $type,
            'event_name' => $name,
            'payload' => $payload,
            'occurred_at' => now(),
        ]);
    }
}
