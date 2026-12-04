<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/** Работа с часовым поясом варианта (в БД всё в UTC). */
class Tz
{
    public static function name(): string
    {
        return config('polls.timezone');
    }

    /** UTC-момент -> строка в поясе варианта. */
    public static function format(?CarbonInterface $date, string $format = 'd.m.Y H:i'): string
    {
        return $date ? $date->copy()->setTimezone(self::name())->format($format) : '';
    }

    /** Значение для input[type=datetime-local]. */
    public static function input(?CarbonInterface $date): string
    {
        return self::format($date, 'Y-m-d\TH:i');
    }

    /** Строка из формы (в поясе варианта) -> UTC. */
    public static function parse(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return Carbon::parse($value, self::name())->utc();
    }

    /** Начало дня в поясе варианта -> UTC. */
    public static function startOfDay(string $date): Carbon
    {
        return Carbon::parse($date, self::name())->startOfDay()->utc();
    }

    public static function endOfDay(string $date): Carbon
    {
        return Carbon::parse($date, self::name())->endOfDay()->utc();
    }
}
