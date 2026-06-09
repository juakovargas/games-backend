<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class DiceTableMatchSummary extends Model
{
    protected $fillable = [
        'uuid',
        'user_id',
        'game_id',
        'game_mode_id',
        'game_session_id',
        'backend_session_uuid',
        'game_code',
        'game_mode_code',
        'play_mode',
        'ai_difficulty',
        'started_at',
        'finished_at',
        'duration_seconds',
        'player_count',
        'winner_player_index',
        'winner_display_name',
        'best_hand_code',
        'best_hand_label',
        'best_hand_faces',
        'best_hand_rank',
        'best_hand_player_index',
        'best_hand_round',
        'hand_counts',
        'roll_source_summary',
        'final_result_summary',
        'metadata',
        'raw_payload',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'best_hand_faces' => 'array',
            'hand_counts' => 'array',
            'roll_source_summary' => 'array',
            'final_result_summary' => 'array',
            'metadata' => 'array',
            'raw_payload' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (DiceTableMatchSummary $summary): void {
            $summary->uuid ??= (string) Str::uuid();
            $summary->game_code ??= 'dice-table';
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function gameMode(): BelongsTo
    {
        return $this->belongsTo(GameMode::class);
    }

    public function gameSession(): BelongsTo
    {
        return $this->belongsTo(GameSession::class);
    }

    public function players(): HasMany
    {
        return $this->hasMany(DiceTableMatchPlayer::class, 'match_summary_id');
    }
}
