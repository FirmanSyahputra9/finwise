<?php

namespace App\Support\Quiz;

class QuizScoring
{
    /**
     * @param  array<int, string>  $selected
     * @param  array<int, string>  $correct
     */
    public static function answersMatch(array $selected, array $correct): bool
    {
        $selected = array_values(array_unique(array_map('strval', $selected)));
        $correct = array_values(array_unique(array_map('strval', $correct)));
        sort($selected, SORT_NATURAL);
        sort($correct, SORT_NATURAL);

        return $selected !== [] && $selected === $correct;
    }

    public static function pointsToHundredths(string|int|float $points): int
    {
        return (int) round((float) $points * 100);
    }

    public static function hundredthsToPoints(int $points): string
    {
        return intdiv($points, 100).'.'.str_pad((string) ($points % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function choiceDisplayLabel(int $index, string $style): string
    {
        if ($style === '123') {
            return (string) ($index + 1);
        }

        $label = '';
        $value = $index + 1;
        while ($value > 0) {
            $value--;
            $label = chr(($style === 'abc' ? 97 : 65) + ($value % 26)).$label;
            $value = intdiv($value, 26);
        }

        return $label;
    }
}
