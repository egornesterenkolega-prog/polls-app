<?php

namespace App\Services;

/** Криптостойкий генератор кода: 9 согласных латиницы в нижнем регистре (вариант 4). */
class ShortCodeGenerator
{
    public function generate(): string
    {
        $alphabet = config('polls.code_alphabet');
        $max = strlen($alphabet) - 1;
        $code = '';
        for ($i = 0; $i < config('polls.code_length'); $i++) {
            $code .= $alphabet[random_int(0, $max)]; // random_int - CSPRNG
        }

        return $code;
    }
}
