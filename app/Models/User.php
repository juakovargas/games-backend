<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\Contracts\HasApiTokens as HasApiTokensContract;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser, HasApiTokensContract
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'last_seen_at',
        'current_game_id',
        'current_session_id',
        'is_admin',
        'is_blocked',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_admin && ! $this->is_blocked;
    }

    public function playerProfile(): HasOne
    {
        return $this->hasOne(PlayerProfile::class);
    }

    public function currentGame(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'current_game_id');
    }

    public function currentSession(): BelongsTo
    {
        return $this->belongsTo(GameSession::class, 'current_session_id');
    }

    public function createdSessions(): HasMany
    {
        return $this->hasMany(GameSession::class, 'created_by_user_id');
    }

    public function gameParticipants(): HasMany
    {
        return $this->hasMany(GameParticipant::class);
    }

    public function diceRolls(): HasMany
    {
        return $this->hasMany(DiceRoll::class);
    }

    public function diceTableMatchSummaries(): HasMany
    {
        return $this->hasMany(DiceTableMatchSummary::class);
    }

    public function diceTableMatchPlayers(): HasMany
    {
        return $this->hasMany(DiceTableMatchPlayer::class);
    }

    public function diceTableUserStat(): HasOne
    {
        return $this->hasOne(DiceTableUserStat::class);
    }

    public function ownedGameRooms(): HasMany
    {
        return $this->hasMany(GameRoom::class, 'owner_user_id');
    }

    public function gameRoomParticipants(): HasMany
    {
        return $this->hasMany(GameRoomParticipant::class);
    }

    public function gameRoomActions(): HasMany
    {
        return $this->hasMany(GameRoomAction::class);
    }

    public function ownedDiceTableRooms(): HasMany
    {
        return $this->hasMany(DiceTableRoom::class, 'owner_user_id');
    }

    public function diceTableRoomParticipants(): HasMany
    {
        return $this->hasMany(DiceTableRoomParticipant::class);
    }

    public function diceTableSessionActions(): HasMany
    {
        return $this->hasMany(DiceTableSessionAction::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'is_admin' => 'boolean',
            'is_blocked' => 'boolean',
            'password' => 'hashed',
        ];
    }
}
