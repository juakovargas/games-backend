<?php

namespace App\Models;

use Database\Factories\GameSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class GameSession extends Model
{
    /** @use HasFactory<GameSessionFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_WAITING = 'waiting';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_FINISHED = 'finished';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_WAITING,
        self::STATUS_ACTIVE,
        self::STATUS_PAUSED,
        self::STATUS_FINISHED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'uuid',
        'game_id',
        'game_mode_id',
        'status',
        'created_by_user_id',
        'winner_user_id',
        'started_at',
        'finished_at',
        'last_activity_at',
        'settings',
        'result_summary',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'settings' => 'array',
            'result_summary' => 'array',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (GameSession $session): void {
            $session->uuid ??= (string) Str::uuid();
            $session->last_activity_at ??= now();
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_user_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(GameParticipant::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(GameEvent::class);
    }

    public function diceRolls(): HasMany
    {
        return $this->hasMany(DiceRoll::class);
    }

    public function gameRoomState(): HasOne
    {
        return $this->hasOne(GameRoomState::class);
    }

    public function gameRoomActions(): HasMany
    {
        return $this->hasMany(GameRoomAction::class);
    }

    public function diceTableSessionState(): HasOne
    {
        return $this->hasOne(DiceTableSessionState::class);
    }

    public function diceTableActions(): HasMany
    {
        return $this->hasMany(DiceTableSessionAction::class);
    }
}
