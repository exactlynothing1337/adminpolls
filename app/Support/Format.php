<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

class Format
{
    public static function duration(int $seconds): string
    {
        return sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
    }

    /** Склонение: 1 ответ, 3 ответа, 5 ответов, 21 ответ, 111 ответов. */
    public static function answers(int $n): string
    {
        $word = match (true) {
            $n % 100 >= 11 && $n % 100 <= 14 => 'ответов',
            $n % 10 === 1 => 'ответ',
            $n % 10 >= 2 && $n % 10 <= 4 => 'ответа',
            default => 'ответов',
        };

        return "$n $word";
    }

    /** UTC из БД → часовой пояс варианта. */
    public static function date(?DateTimeInterface $date, string $format = 'd.m.Y H:i'): string
    {
        return $date ? Carbon::instance($date)->timezone(config('polls.timezone'))->format($format) : '—';
    }
}
