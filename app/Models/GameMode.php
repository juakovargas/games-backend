<?php

namespace App\Models;

use Database\Factories\GameModeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GameMode extends Model
{
    /** @use HasFactory<GameModeFactory> */
    use HasFactory;

    protected $fillable = [
        'game_id',
        'code',
        'name',
        'description',
        'min_players',
        'max_players',
        'is_active',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'settings' => 'array',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(GameSession::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(GameRoom::class);
    }

    public function roomStates(): HasMany
    {
        return $this->hasMany(GameRoomState::class);
    }

    public function diceTableRooms(): HasMany
    {
        return $this->hasMany(DiceTableRoom::class);
    }

    public function diceTableSessionStates(): HasMany
    {
        return $this->hasMany(DiceTableSessionState::class);
    }
}
