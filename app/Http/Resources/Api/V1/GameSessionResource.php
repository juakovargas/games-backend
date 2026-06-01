<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GameSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'game_id' => $this->game_id,
            'game_mode_id' => $this->game_mode_id,
            'status' => $this->status,
            'created_by_user_id' => $this->created_by_user_id,
            'winner_user_id' => $this->winner_user_id,
            'started_at' => $this->started_at?->toISOString(),
            'finished_at' => $this->finished_at?->toISOString(),
            'last_activity_at' => $this->last_activity_at?->toISOString(),
            'settings' => $this->settings,
            'result_summary' => $this->result_summary,
            'metadata' => $this->metadata,
            'game' => $this->whenLoaded('game', fn () => new GameResource($this->game)),
            'mode' => $this->whenLoaded('mode', fn () => new GameModeResource($this->mode)),
            'participants' => GameParticipantResource::collection($this->whenLoaded('participants')),
        ];
    }
}
