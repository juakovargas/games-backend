<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'last_seen_at' => $this->last_seen_at?->toISOString(),
            'current_game_id' => $this->current_game_id,
            'current_session_id' => $this->current_session_id,
            'is_admin' => (bool) $this->is_admin,
            'is_blocked' => (bool) $this->is_blocked,
            'player_profile' => $this->whenLoaded(
                'playerProfile',
                fn () => new PlayerProfileResource($this->playerProfile),
            ),
        ];
    }
}
