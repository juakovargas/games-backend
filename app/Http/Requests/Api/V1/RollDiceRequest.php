<?php

namespace App\Http\Requests\Api\V1;

use App\Services\Games\DiceTable\DiceProfileCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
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
            'dice_count' => ['nullable', 'integer', 'min:1', 'max:'.config('games-api.max_dice_count')],
            'sides' => ['nullable', 'integer', 'min:2', 'max:'.config('games-api.max_dice_sides')],
            'dice_sides' => ['nullable', 'integer', 'min:2', 'max:'.config('games-api.max_dice_sides')],
            'dice_type' => ['nullable', 'string', 'max:80', $safeCode, Rule::in(DiceProfileCatalog::supportedDiceTypes())],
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
                $profileCode = $this->input('dice_profile_code');
                $diceType = DiceProfileCatalog::inferDiceType($this->input('dice_type'), $profileCode);
                $hasSides = $this->has('dice_sides') || $this->has('sides');
                $sides = (int) $this->input(
                    'dice_sides',
                    $this->input('sides', $diceType === DiceProfileCatalog::TYPE_FATE ? DiceProfileCatalog::FATE_SIDES : 6),
                );

                if ($diceType === DiceProfileCatalog::TYPE_POKER && $sides !== 6) {
                    $validator->errors()->add('sides', 'Poker dice must use 6 sides.');
                }

                if ($diceType === DiceProfileCatalog::TYPE_POKER && filled($profileCode) && $profileCode !== DiceProfileCatalog::POKER_PROFILE) {
                    $validator->errors()->add('dice_profile_code', 'Poker dice must use the poker_faces_a_k_q_j_10_9 profile.');
                }

                if ($diceType === DiceProfileCatalog::TYPE_FATE && $hasSides && $sides !== DiceProfileCatalog::FATE_SIDES) {
                    $validator->errors()->add('sides', 'Fate/Fudge dice must use 3 sides.');
                }

                if ($diceType === DiceProfileCatalog::TYPE_FATE && filled($profileCode) && $profileCode !== DiceProfileCatalog::FATE_PROFILE) {
                    $validator->errors()->add('dice_profile_code', 'Fate/Fudge dice must use the fate_fudge_minus_blank_plus profile.');
                }

                if ($profileCode === DiceProfileCatalog::FATE_PROFILE && $diceType !== DiceProfileCatalog::TYPE_FATE) {
                    $validator->errors()->add('dice_type', 'The fate_fudge_minus_blank_plus profile requires dice_type fate.');
                }

                $numericProfileSides = DiceProfileCatalog::numericProfileSides($profileCode);
                if ($numericProfileSides !== null) {
                    if (! DiceProfileCatalog::isNumericType($diceType)) {
                        $validator->errors()->add('dice_type', 'Standard numeric profiles require dice_type numeric or standard.');
                    }

                    if ($hasSides && $sides !== $numericProfileSides) {
                        $validator->errors()->add('sides', "The {$profileCode} profile must use {$numericProfileSides} sides.");
                    }
                }

                if ($this->has('metadata') && strlen((string) json_encode($this->input('metadata'))) > 8192) {
                    $validator->errors()->add('metadata', 'Metadata is too large.');
                }
            },
        ];
    }
}
