<?php

namespace App\Models;

use Database\Factories\GameFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Game extends Model
{
    /** @use HasFactory<GameFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function modes(): HasMany
    {
        return $this->hasMany(GameMode::class);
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
