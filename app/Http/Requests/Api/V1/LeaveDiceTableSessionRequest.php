<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class LeaveDiceTableSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'player_slot' => ['required', 'integer', 'min:1', 'max:8'],
            'metadata' => ['nullable', 'array'],
            'metadata.client_action_id' => ['nullable', 'string', 'max:120'],
        ];
    }
}
