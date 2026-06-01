<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class FinishGameSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'winner_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'result_summary' => ['nullable', 'array'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
