<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GameModeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'game_id' => $this->game_id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'min_players' => $this->min_players,
            'max_players' => $this->max_players,
            'is_active' => (bool) $this->is_active,
            'settings' => $this->settings,
        ];
    }
}
