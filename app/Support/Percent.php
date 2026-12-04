<?php

namespace App\Support;

class Percent
{
    /**
     * Метод наибольшего остатка: целые проценты, сумма ровно 100 (если есть ответы).
     * При равных остатках преимущество у элемента с меньшим порядковым номером.
     *
     * @param  array<int|string,int>  $counts  ключ => количество, порядок массива = порядковый номер
     * @return array<int|string,int>
     */
    public static function largestRemainder(array $counts): array
    {
        $total = array_sum($counts);
        if ($total <= 0) {
            return array_map(fn () => 0, $counts);
        }

        $result = [];
        $remainders = [];
        $index = 0;
        foreach ($counts as $key => $count) {
            // Целочисленная арифметика, чтобы не терять точность на float.
            $scaled = $count * 100;
            $result[$key] = intdiv($scaled, $total);
            $remainders[] = ['key' => $key, 'rem' => $scaled % $total, 'idx' => $index++];
        }

        $left = 100 - array_sum($result);

        usort($remainders, fn ($a, $b) => [$b['rem'], $a['idx']] <=> [$a['rem'], $b['idx']]);

        for ($i = 0; $i < $left; $i++) {
            $result[$remainders[$i]['key']]++;
        }

        return $result;
    }
}
