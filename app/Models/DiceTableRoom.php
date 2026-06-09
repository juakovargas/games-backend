<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class DiceTableRoom extends Model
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
        'player_count',
        'max_players',
        'spectator_count',
        'rules',
        'settings',
        'metadata',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'rules' => 'array',
            'settings' => 'array',
            'metadata' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (DiceTableRoom $room): void {
            $room->uuid ??= (string) Str::uuid();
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
        return $this->hasMany(DiceTableRoomParticipant::class, 'room_id');
    }

    public function sessionState(): HasOne
    {
        return $this->hasOne(DiceTableSessionState::class, 'room_id');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(DiceTableSessionAction::class, 'room_id');
    }
}
