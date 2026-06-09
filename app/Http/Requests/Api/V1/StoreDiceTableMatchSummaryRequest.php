<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDiceTableMatchSummaryRequest extends FormRequest
{
    public const HAND_CODES = [
        'high_card',
        'pair',
        'two_pair',
        'three_of_a_kind',
        'straight',
        'full_house',
        'four_of_a_kind',
        'five_of_a_kind',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'game_code' => ['required', 'string', 'max:80', Rule::in(['dice-table'])],
            'game_mode_code' => ['required', 'string', 'max:80'],
            'backend_session_uuid' => ['nullable', 'string', 'max:80'],
            'play_mode' => ['nullable', 'string', 'max:80'],
            'ai_difficulty' => ['nullable', 'string', Rule::in(['easy', 'normal', 'hard'])],
            'started_at' => ['nullable', 'date'],
            'finished_at' => ['nullable', 'date'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:604800'],
            'player_count' => ['nullable', 'integer', 'min:1', 'max:8'],
            'winner_player_index' => ['nullable', 'integer', 'min:1', 'max:8'],
            'winner_display_name' => ['nullable', 'string', 'max:120'],
            'best_hand' => ['nullable', 'array'],
            'best_hand.player_index' => ['nullable', 'integer', 'min:1', 'max:8'],
            'best_hand.hand_code' => ['nullable', 'string', 'max:80', Rule::in(self::HAND_CODES)],
            'best_hand.hand_label' => ['nullable', 'string', 'max:120'],
            'best_hand.faces' => ['nullable', 'array', 'max:20'],
            'best_hand.faces.*' => ['nullable', 'string', 'max:20'],
            'best_hand.rank' => ['nullable', 'integer'],
            'best_hand.round' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'hand_counts' => ['nullable', 'array'],
            'players' => ['required', 'array', 'min:1', 'max:8'],
            'players.*.player_index' => ['required', 'integer', 'min:1', 'max:8'],
            'players.*.display_name' => ['nullable', 'string', 'max:120'],
            'players.*.auth_provider' => ['nullable', 'string', 'max:80'],
            'players.*.is_ai' => ['nullable', 'boolean'],
            'players.*.ai_difficulty' => ['nullable', 'string', Rule::in(['easy', 'normal', 'hard'])],
            'players.*.final_position' => ['nullable', 'integer', 'min:1', 'max:8'],
            'players.*.rounds_won' => ['nullable', 'integer', 'min:0'],
            'players.*.total_rolls' => ['nullable', 'integer', 'min:0'],
            'players.*.best_hand_code' => ['nullable', 'string', 'max:80', Rule::in(self::HAND_CODES)],
            'players.*.best_hand_label' => ['nullable', 'string', 'max:120'],
            'players.*.best_hand_faces' => ['nullable', 'array', 'max:20'],
            'players.*.best_hand_faces.*' => ['nullable', 'string', 'max:20'],
            'players.*.best_hand_rank' => ['nullable', 'integer'],
            'players.*.hand_counts' => ['nullable', 'array'],
            'players.*.metadata' => ['nullable', 'array'],
            'roll_source_summary' => ['nullable', 'array'],
            'final_result_summary' => ['nullable', 'array'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
