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
        return [
            'dice_count' => ['nullable', 'integer', 'min:1', 'max:' . config('games-api.max_dice_count')],
            'sides' => ['nullable', 'integer', 'min:2', 'max:' . config('games-api.max_dice_sides')],
            'dice_type' => ['nullable', 'string', 'in:standard,poker'],
            'client_seed' => ['nullable', 'string', 'max:255'],
            'metadata' => ['nullable', 'array', 'max:50'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $diceType = $this->input('dice_type', 'standard');
                $sides = (int) $this->input('sides', $diceType === 'poker' ? 6 : 6);

                if ($diceType === 'poker' && $sides !== 6) {
                    $validator->errors()->add('sides', 'Poker dice must use 6 sides.');
                }
            },
        ];
    }
}
