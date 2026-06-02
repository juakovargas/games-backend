<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PingRequest;
use App\Http\Requests\Api\V1\UpdateProfileRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\GameEvent;
use App\Models\GameSession;
use App\Models\PlayerProfile;
use App\Services\ClientActivityLogger;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class MeController extends Controller
{
    use ApiResponse;

    public function show(): JsonResponse
    {
        return $this->success(new UserResource(request()->user()->load('playerProfile')));
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if (array_key_exists('name', $data)) {
            $user->forceFill(['name' => $data['name']])->save();
        }

        $profileData = array_intersect_key($data, array_flip([
            'display_name',
            'avatar_url',
            'country',
            'language',
            'metadata',
        ]));

        if ($profileData !== []) {
            $profile = PlayerProfile::query()->firstOrNew(['user_id' => $user->id]);

            if (! $profile->exists && ! array_key_exists('display_name', $profileData)) {
                $profileData['display_name'] = $user->name;
            }

            $profile->fill($profileData)->save();
        }

        return $this->success(new UserResource($user->refresh()->load('playerProfile')), 'Profile updated.');
    }

    public function ping(PingRequest $request, ClientActivityLogger $activityLogger): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $game = $activityLogger->resolveGame($request);
        $gameId = $game?->id ?? $data['current_game_id'] ?? null;

        $sessionId = $data['current_session_id'] ?? null;
        if (! $sessionId && filled($data['current_session_uuid'] ?? null)) {
            $sessionId = GameSession::query()->where('uuid', $data['current_session_uuid'])->value('id');
        }

        $session = $sessionId
            ? GameSession::query()->with('game')->whereKey($sessionId)->first()
            : $activityLogger->resolveSession($request);

        if ($session && ! $gameId) {
            $gameId = $session->game_id;
            $game = $session->game;
        }

        $attributes = ['last_seen_at' => now()];

        if (array_key_exists('current_game_id', $data) || array_key_exists('current_game_code', $data) || filled($request->header('X-Game-Id'))) {
            $attributes['current_game_id'] = $gameId;
        }

        if (array_key_exists('current_session_id', $data) || array_key_exists('current_session_uuid', $data)) {
            $attributes['current_session_id'] = $session?->id;
        }

        $user->forceFill($attributes)->save();

        if ($session) {
            $session->forceFill(['last_activity_at' => now()])->save();

            GameEvent::query()->create([
                'game_session_id' => $session->id,
                'game_participant_id' => $session->participants()->where('user_id', $user->id)->value('id'),
                'user_id' => $user->id,
                'event_type' => 'heartbeat',
                'event_name' => 'user_ping',
                'payload' => [
                    'client' => $request->header('X-Game-Client'),
                    'app_version' => $request->header('X-App-Version'),
                    'request_id' => $request->header('X-Request-Id'),
                ],
                'occurred_at' => now(),
            ]);
        }

        $activityLogger->record(
            $request,
            '/api/v1/me/ping',
            200,
            ['source' => 'ping'],
            $user,
            $game,
            $session,
        );

        return $this->success(new UserResource($user->refresh()->load('playerProfile')), 'Ping updated.');
    }
}
