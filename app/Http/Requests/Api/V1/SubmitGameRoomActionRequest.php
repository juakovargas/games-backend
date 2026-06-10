<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class SubmitGameRoomActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'string', 'max:80'],
            'player_slot' => ['required', 'integer', 'min:1', 'max:8'],
            'locked_indices' => ['nullable', 'array'],
            'locked_indices.*' => ['integer', 'min:0', 'max:4'],
            'expected_version' => ['nullable', 'integer', 'min:1'],
            'client_action_id' => ['nullable', 'string', 'max:120'],
            'metadata' => ['nullable', 'array'],
            'metadata.client_action_id' => ['nullable', 'string', 'max:120'],
        ];
    }
}
