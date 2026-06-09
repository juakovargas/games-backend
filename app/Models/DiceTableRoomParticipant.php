<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class DiceTableRoomParticipant extends Model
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
        'player_slot',
        'display_name',
        'auth_provider',
        'participant_type',
        'status',
        'is_host',
        'is_ai',
        'ai_difficulty',
        'last_seen_at',
        'joined_at',
        'left_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_host' => 'boolean',
            'is_ai' => 'boolean',
            'last_seen_at' => 'datetime',
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (DiceTableRoomParticipant $participant): void {
            $participant->uuid ??= (string) Str::uuid();
        });
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(DiceTableRoom::class, 'room_id');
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
        return $this->hasMany(DiceTableSessionAction::class, 'participant_id');
    }
}
