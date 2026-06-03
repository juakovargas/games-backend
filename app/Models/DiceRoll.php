<?php

namespace App\Models;

use Database\Factories\DiceRollFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DiceRoll extends Model
{
    /** @use HasFactory<DiceRollFactory> */
    use HasFactory;

    protected $fillable = [
        'game_id',
        'game_mode_code',
        'game_session_id',
        'game_participant_id',
        'user_id',
        'roll_uuid',
        'dice_count',
        'dice_sides',
        'dice_type',
        'dice_profile_code',
        'roll_context',
        'result',
        'interpreted_results',
        'normalized_result',
        'combination_name',
        'roll_index',
        'turn_index',
        'round_index',
        'is_free_roll',
        'client_seed',
        'server_seed',
        'server_hash',
        'rolled_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'result' => 'array',
            'interpreted_results' => 'array',
            'is_free_roll' => 'boolean',
            'rolled_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (DiceRoll $roll): void {
            $roll->roll_uuid ??= (string) Str::uuid();
            $roll->rolled_at ??= now();
        });
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(GameSession::class, 'game_session_id');
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(GameParticipant::class, 'game_participant_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
