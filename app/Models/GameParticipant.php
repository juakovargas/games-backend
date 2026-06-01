<?php

namespace App\Models;

use Database\Factories\GameParticipantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GameParticipant extends Model
{
    /** @use HasFactory<GameParticipantFactory> */
    use HasFactory;

    public const STATUS_JOINED = 'joined';
    public const STATUS_READY = 'ready';
    public const STATUS_PLAYING = 'playing';
    public const STATUS_LEFT = 'left';
    public const STATUS_DISCONNECTED = 'disconnected';
    public const STATUS_FINISHED = 'finished';

    public const STATUSES = [
        self::STATUS_JOINED,
        self::STATUS_READY,
        self::STATUS_PLAYING,
        self::STATUS_LEFT,
        self::STATUS_DISCONNECTED,
        self::STATUS_FINISHED,
    ];

    protected $fillable = [
        'game_session_id',
        'user_id',
        'guest_name',
        'player_number',
        'status',
        'score',
        'joined_at',
        'left_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(GameSession::class, 'game_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(GameEvent::class);
    }

    public function diceRolls(): HasMany
    {
        return $this->hasMany(DiceRoll::class);
    }
}
