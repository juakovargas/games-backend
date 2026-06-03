<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RollDiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $safeCode = 'regex:/^[a-z0-9][a-z0-9_:-]*$/';

        return [
            'dice_count' => ['nullable', 'integer', 'min:1', 'max:' . config('games-api.max_dice_count')],
            'sides' => ['nullable', 'integer', 'min:2', 'max:' . config('games-api.max_dice_sides')],
            'dice_sides' => ['nullable', 'integer', 'min:2', 'max:' . config('games-api.max_dice_sides')],
            'dice_type' => ['nullable', 'string', 'max:80', $safeCode],
            'game_mode_code' => ['nullable', 'string', 'max:80', $safeCode],
            'dice_profile_code' => ['nullable', 'string', 'max:80', $safeCode],
            'roll_context' => ['nullable', 'string', 'max:80', $safeCode],
            'roll_index' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'turn_index' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'round_index' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_free_roll' => ['nullable', 'boolean'],
            'client_seed' => ['nullable', 'string', 'max:255'],
            'metadata' => ['nullable', 'array', 'max:50'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $diceType = $this->input('dice_type', 'standard');
                $sides = (int) $this->input('dice_sides', $this->input('sides', 6));

                if ($diceType === 'poker' && $sides !== 6) {
                    $validator->errors()->add('sides', 'Poker dice must use 6 sides.');
                }

                if ($this->has('metadata') && strlen((string) json_encode($this->input('metadata'))) > 8192) {
                    $validator->errors()->add('metadata', 'Metadata is too large.');
                }
            },
        ];
    }
}
