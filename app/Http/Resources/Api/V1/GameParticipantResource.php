<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GameParticipantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'game_session_id' => $this->game_session_id,
            'user_id' => $this->user_id,
            'guest_name' => $this->guest_name,
            'player_number' => $this->player_number,
            'status' => $this->status,
            'score' => $this->score,
            'joined_at' => $this->joined_at?->toISOString(),
            'left_at' => $this->left_at?->toISOString(),
            'metadata' => $this->metadata,
            'user' => $this->whenLoaded('user', fn () => new UserResource($this->user)),
        ];
    }
}
