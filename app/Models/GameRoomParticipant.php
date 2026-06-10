<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class GameRoomParticipant extends Model
{
    public const STATUS_JOINED = 'joined';

    public const STATUS_READY = 'ready';

    public const STATUS_DISCONNECTED = 'disconnected';

    public const STATUS_LEFT = 'left';

    protected $fillable = [
        'uuid',
        'room_id',
        'user_id',
        'player_profile_id',
        'participant_slot',
        'display_name',
        'auth_provider',
        'participant_type',
        'status',
        'is_host',
        'is_ai',
        'ai_difficulty',
        'joined_at',
        'left_at',
        'last_seen_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_host' => 'boolean',
            'is_ai' => 'boolean',
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (GameRoomParticipant $participant): void {
            $participant->uuid ??= (string) Str::uuid();
        });
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(GameRoom::class, 'room_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function playerProfile(): BelongsTo
    {
        return $this->belongsTo(PlayerProfile::class);
    }

    public function actions(): HasMany
    {
        return $this->hasMany(GameRoomAction::class, 'participant_id');
    }
}
