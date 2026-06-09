<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class DiceTableSessionState extends Model
{
    protected $fillable = [
        'uuid',
        'room_id',
        'game_session_id',
        'game_id',
        'game_mode_id',
        'game_code',
        'game_mode_code',
        'status',
        'version',
        'current_player_slot',
        'round_index',
        'turn_index',
        'roll_index',
        'state',
        'public_state',
        'private_state',
        'allowed_actions',
        'last_action_id',
        'winner_slot',
        'started_at',
        'finished_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'state' => 'array',
            'public_state' => 'array',
            'private_state' => 'array',
            'allowed_actions' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (DiceTableSessionState $state): void {
            $state->uuid ??= (string) Str::uuid();
        });
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(DiceTableRoom::class, 'room_id');
    }

    public function gameSession(): BelongsTo
    {
        return $this->belongsTo(GameSession::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function mode(): BelongsTo
    {
        return $this->belongsTo(GameMode::class, 'game_mode_id');
    }

    public function lastAction(): BelongsTo
    {
        return $this->belongsTo(DiceTableSessionAction::class, 'last_action_id');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(DiceTableSessionAction::class, 'session_state_id');
    }
}
