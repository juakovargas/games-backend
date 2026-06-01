<?php

namespace App\Services\Games\DiceTable;

class PokerDiceEvaluator
{
    public const FACES = ['A', 'K', 'Q', 'J', '10', '9'];

    public const NUMERIC_FACE_MAP = [
        1 => '9',
        2 => '10',
        3 => 'J',
        4 => 'Q',
        5 => 'K',
        6 => 'A',
    ];

    public function evaluate(array $results): array
    {
        $normalized = $this->normalize($results);
        $counts = array_count_values($normalized);
        rsort($counts);

        $unique = array_values(array_unique($normalized));
        $isStraight = $unique === ['A', 'K', 'Q', 'J', '10']
            || $unique === ['K', 'Q', 'J', '10', '9'];

        $combinationName = match (true) {
            $counts === [5] => 'five_of_a_kind',
            $counts === [4, 1] => 'four_of_a_kind',
            $counts === [3, 2] => 'full_house',
            $isStraight => 'straight',
            $counts === [3, 1, 1] => 'three_of_a_kind',
            $counts === [2, 2, 1] => 'two_pair',
            $counts === [2, 1, 1, 1] => 'pair',
            default => 'high_card',
        };

        return [
            'normalized_result' => implode(',', $normalized),
            'combination_name' => $combinationName,
            'counts' => array_count_values($normalized),
            'readable_summary' => str_replace('_', ' ', $combinationName),
        ];
    }

    public function normalize(array $results): array
    {
        $rank = array_flip(self::FACES);

        usort($results, static fn (string $a, string $b): int => ($rank[$a] ?? 99) <=> ($rank[$b] ?? 99));

        return array_values($results);
    }

    public function interpretNumericResults(array $results): array
    {
        return array_map(
            static fn (int $value): string => self::NUMERIC_FACE_MAP[$value] ?? 'unknown',
            $results,
        );
    }
}
