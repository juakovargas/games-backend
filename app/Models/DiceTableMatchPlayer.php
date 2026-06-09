<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiceTableMatchPlayer extends Model
{
    protected $fillable = [
        'match_summary_id',
        'user_id',
        'player_index',
        'display_name',
        'auth_provider',
        'is_ai',
        'ai_difficulty',
        'final_position',
        'rounds_won',
        'total_rolls',
        'best_hand_code',
        'best_hand_label',
        'best_hand_faces',
        'best_hand_rank',
        'hand_counts',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_ai' => 'boolean',
            'best_hand_faces' => 'array',
            'hand_counts' => 'array',
            'metadata' => 'array',
        ];
    }

    public function matchSummary(): BelongsTo
    {
        return $this->belongsTo(DiceTableMatchSummary::class, 'match_summary_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
