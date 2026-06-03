<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DiceRollResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'game_id' => $this->game_id,
            'game_mode_code' => $this->game_mode_code,
            'game_session_id' => $this->game_session_id,
            'game_participant_id' => $this->game_participant_id,
            'user_id' => $this->user_id,
            'roll_uuid' => $this->roll_uuid,
            'dice_count' => $this->dice_count,
            'sides' => $this->dice_sides,
            'dice_sides' => $this->dice_sides,
            'dice_type' => $this->dice_type,
            'dice_profile_code' => $this->dice_profile_code,
            'roll_context' => $this->roll_context,
            'result' => $this->result,
            'interpreted_results' => $this->interpreted_results,
            'normalized_result' => $this->normalized_result,
            'combination_name' => $this->combination_name,
            'roll_index' => $this->roll_index,
            'turn_index' => $this->turn_index,
            'round_index' => $this->round_index,
            'is_free_roll' => $this->is_free_roll,
            'client_seed' => $this->client_seed,
            'server_hash' => $this->server_hash,
            'rolled_at' => $this->rolled_at?->toISOString(),
            'metadata' => $this->metadata,
        ];
    }
}
