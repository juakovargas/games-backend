<?php

namespace App\Models;

use Database\Factories\PlayerProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlayerProfile extends Model
{
    /** @use HasFactory<PlayerProfileFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'display_name',
        'avatar_url',
        'country',
        'language',
        'total_games_played',
        'total_games_won',
        'total_games_lost',
        'total_games_drawn',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function roomParticipants(): HasMany
    {
        return $this->hasMany(GameRoomParticipant::class);
    }
}
