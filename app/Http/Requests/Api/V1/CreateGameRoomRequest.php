<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class CreateGameRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'game_code' => ['required', 'string', 'max:80', 'exists:games,code'],
            'game_mode_code' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9][a-z0-9_:-]*$/'],
            'visibility' => ['required', 'string', 'in:private,public_future,friends_future'],
            'player_count' => ['required', 'integer', 'min:2', 'max:8'],
            'rules' => ['nullable', 'array'],
            'rules.rounds' => ['nullable', 'integer', 'min:1', 'max:20'],
            'rules.max_rolls' => ['nullable', 'integer', 'min:1', 'max:10'],
            'rules.timer_seconds' => ['nullable', 'integer', 'min:0', 'max:3600'],
            'rules.ai_allowed' => ['nullable', 'boolean'],
            'settings' => ['nullable', 'array'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
