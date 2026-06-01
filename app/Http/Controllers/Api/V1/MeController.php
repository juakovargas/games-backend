<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PingRequest;
use App\Http\Requests\Api\V1\UpdateProfileRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\Game;
use App\Models\GameSession;
use App\Models\PlayerProfile;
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

    public function ping(PingRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $gameId = $data['current_game_id'] ?? null;
        if (! $gameId && filled($data['current_game_code'] ?? null)) {
            $gameId = Game::query()->where('code', $data['current_game_code'])->value('id');
        }

        $sessionId = $data['current_session_id'] ?? null;
        if (! $sessionId && filled($data['current_session_uuid'] ?? null)) {
            $sessionId = GameSession::query()->where('uuid', $data['current_session_uuid'])->value('id');
        }

        $attributes = ['last_seen_at' => now()];

        if (array_key_exists('current_game_id', $data) || array_key_exists('current_game_code', $data)) {
            $attributes['current_game_id'] = $gameId;
        }

        if (array_key_exists('current_session_id', $data) || array_key_exists('current_session_uuid', $data)) {
            $attributes['current_session_id'] = $sessionId;
        }

        $user->forceFill($attributes)->save();

        return $this->success(new UserResource($user->refresh()->load('playerProfile')), 'Ping updated.');
    }
}
