<?php

namespace App\Services\Games\DiceTable;

class DiceProfileCatalog
{
    public const TYPE_STANDARD = 'standard';

    public const TYPE_NUMERIC = 'numeric';

    public const TYPE_POKER = 'poker';

    public const TYPE_FATE = 'fate';

    public const POKER_PROFILE = 'poker_faces_a_k_q_j_10_9';

    public const FATE_PROFILE = 'fate_fudge_minus_blank_plus';

    public const FATE_SIDES = 3;

    public const NUMERIC_PROFILE_SIDES = [
        'standard_d4' => 4,
        'standard_d6' => 6,
        'standard_d8' => 8,
        'standard_d10' => 10,
        'standard_d12' => 12,
        'standard_d20' => 20,
        'standard_d100' => 100,
    ];

    public const FATE_SYMBOLS = [
        -1 => '-',
        0 => '0',
        1 => '+',
    ];

    public static function supportedDiceTypes(): array
    {
        return [
            self::TYPE_STANDARD,
            self::TYPE_NUMERIC,
            self::TYPE_POKER,
            self::TYPE_FATE,
        ];
    }

    public static function supportedProfileCodes(): array
    {
        return [
            ...array_keys(self::NUMERIC_PROFILE_SIDES),
            self::POKER_PROFILE,
            self::FATE_PROFILE,
        ];
    }

    public static function inferDiceType(?string $diceType, ?string $profileCode): string
    {
        if ($diceType !== null && $diceType !== '') {
            return $diceType;
        }

        return match ($profileCode) {
            self::POKER_PROFILE => self::TYPE_POKER,
            self::FATE_PROFILE => self::TYPE_FATE,
            default => self::TYPE_STANDARD,
        };
    }

    public static function isNumericType(?string $diceType): bool
    {
        return in_array($diceType ?? self::TYPE_STANDARD, [self::TYPE_STANDARD, self::TYPE_NUMERIC], true);
    }

    public static function numericProfileForSides(int $sides): string
    {
        return "standard_d{$sides}";
    }

    public static function numericProfileSides(?string $profileCode): ?int
    {
        return self::NUMERIC_PROFILE_SIDES[$profileCode] ?? null;
    }

    public static function fateSymbolForValue(int $value): string
    {
        return self::FATE_SYMBOLS[$value] ?? '0';
    }

    public static function formatSignedTotal(int $total): string
    {
        return $total > 0 ? "+{$total}" : (string) $total;
    }
}
