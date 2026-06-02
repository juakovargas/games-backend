<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'game_id',
        'game_session_id',
        'client',
        'game_code',
        'app_version',
        'request_id',
        'endpoint',
        'method',
        'ip_address',
        'user_agent',
        'status_code',
        'is_test',
        'occurred_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_test' => 'boolean',
            'occurred_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(GameSession::class, 'game_session_id');
    }
}
