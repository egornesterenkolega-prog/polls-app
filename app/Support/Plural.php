<?php

namespace App\Support;

class Plural
{
    /** Русское склонение: 1 ответ, 3 ответа, 5 ответов, 21 ответ, 111 ответов. */
    public static function choose(int $n, string $one, string $few, string $many): string
    {
        $n = abs($n);
        $mod100 = $n % 100;
        $mod10 = $n % 10;

        if ($mod100 >= 11 && $mod100 <= 14) {
            return $many;
        }

        return match (true) {
            $mod10 === 1 => $one,
            $mod10 >= 2 && $mod10 <= 4 => $few,
            default => $many,
        };
    }

    public static function answers(int $n): string
    {
        return $n.' '.self::choose($n, 'ответ', 'ответа', 'ответов');
    }
}
