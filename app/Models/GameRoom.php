<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class GameRoom extends Model
{
    public const STATUS_WAITING = 'waiting';

    public const STATUS_READY = 'ready';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_FINISHED = 'finished';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_ABANDONED = 'abandoned';

    protected $fillable = [
        'uuid',
        'room_code',
        'game_id',
        'game_mode_id',
        'game_code',
        'game_mode_code',
        'owner_user_id',
        'visibility',
        'status',
        'room_type',
        'max_players',
        'min_players',
        'current_players',
        'max_spectators',
        'current_spectators',
        'rules',
        'settings',
        'metadata',
        'started_at',
        'finished_at',
        'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'rules' => 'array',
            'settings' => 'array',
            'metadata' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'last_activity_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (GameRoom $room): void {
            $room->uuid ??= (string) Str::uuid();
            $room->last_activity_at ??= now();
        });
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function mode(): BelongsTo
    {
        return $this->belongsTo(GameMode::class, 'game_mode_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(GameRoomParticipant::class, 'room_id');
    }

    public function states(): HasMany
    {
        return $this->hasMany(GameRoomState::class, 'room_id');
    }

    public function currentState(): HasOne
    {
        return $this->hasOne(GameRoomState::class, 'room_id')->latestOfMany();
    }

    public function actions(): HasMany
    {
        return $this->hasMany(GameRoomAction::class, 'room_id');
    }
}
