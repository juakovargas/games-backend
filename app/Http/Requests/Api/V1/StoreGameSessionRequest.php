<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreGameSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'game_code' => ['required', 'string', 'exists:games,code'],
            'game_mode_code' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9][a-z0-9_:-]*$/'],
            'settings' => ['nullable', 'array'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
