<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiceTableUserStat extends Model
{
    protected $fillable = [
        'user_id',
        'games_played',
        'games_won',
        'games_lost',
        'games_drawn',
        'vs_ai_games_played',
        'vs_ai_games_won',
        'local_games_played',
        'online_games_played',
        'total_rolls',
        'server_rolls',
        'local_fallback_rolls',
        'best_dice_poker_hand_code',
        'best_dice_poker_hand_rank',
        'best_dice_poker_hand_faces',
        'best_dice_poker_hand_at',
        'hand_counts',
        'favorite_dice_type',
        'favorite_game_mode_code',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'best_dice_poker_hand_faces' => 'array',
            'best_dice_poker_hand_at' => 'datetime',
            'hand_counts' => 'array',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
