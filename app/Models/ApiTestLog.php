<?php

namespace App\Models;

use Database\Factories\ApiTestLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiTestLog extends Model
{
    /** @use HasFactory<ApiTestLogFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'game_id',
        'endpoint_key',
        'method',
        'url',
        'request_headers',
        'request_body',
        'response_status',
        'response_body',
        'duration_ms',
        'is_test',
        'executed_at',
    ];

    protected function casts(): array
    {
        return [
            'request_headers' => 'array',
            'request_body' => 'array',
            'response_body' => 'array',
            'is_test' => 'boolean',
            'executed_at' => 'datetime',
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
}
