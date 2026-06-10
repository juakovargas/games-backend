<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class GameRoomState extends Model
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
        'current_participant_slot',
        'round_index',
        'turn_index',
        'action_index',
        'state',
        'public_state',
        'private_state',
        'allowed_actions',
        'winner_participant_slot',
        'last_action_id',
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
        static::creating(function (GameRoomState $state): void {
            $state->uuid ??= (string) Str::uuid();
        });
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(GameRoom::class, 'room_id');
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
        return $this->belongsTo(GameRoomAction::class, 'last_action_id');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(GameRoomAction::class, 'room_state_id');
    }
}
