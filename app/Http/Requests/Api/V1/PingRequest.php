<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class PingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_game_id' => ['nullable', 'integer', 'exists:games,id'],
            'current_game_code' => ['nullable', 'string', 'exists:games,code'],
            'current_session_id' => ['nullable', 'integer', 'exists:game_sessions,id'],
            'current_session_uuid' => ['nullable', 'uuid', 'exists:game_sessions,uuid'],
        ];
    }
}
