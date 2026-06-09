<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DiceTableSessionAction extends Model
{
    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_IGNORED = 'ignored';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'uuid',
        'room_id',
        'session_state_id',
        'game_session_id',
        'user_id',
        'participant_id',
        'player_slot',
        'action',
        'action_status',
        'client_action_id',
        'request_payload',
        'result_payload',
        'state_before_version',
        'state_after_version',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'request_payload' => 'array',
            'result_payload' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (DiceTableSessionAction $action): void {
            $action->uuid ??= (string) Str::uuid();
        });
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(DiceTableRoom::class, 'room_id');
    }

    public function sessionState(): BelongsTo
    {
        return $this->belongsTo(DiceTableSessionState::class, 'session_state_id');
    }

    public function gameSession(): BelongsTo
    {
        return $this->belongsTo(GameSession::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(DiceTableRoomParticipant::class, 'participant_id');
    }
}
