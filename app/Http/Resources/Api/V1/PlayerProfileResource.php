<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlayerProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'display_name' => $this->display_name,
            'avatar_url' => $this->avatar_url,
            'country' => $this->country,
            'language' => $this->language,
            'total_games_played' => $this->total_games_played,
            'total_games_won' => $this->total_games_won,
            'total_games_lost' => $this->total_games_lost,
            'total_games_drawn' => $this->total_games_drawn,
            'metadata' => $this->metadata,
        ];
    }
}
