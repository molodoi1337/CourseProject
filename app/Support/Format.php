<?php

namespace App\Support;

/**
 * Форматирование значений для вывода в интерфейсе.
 */
class Format
{
    /** Интервал повторения в коротком виде: «6 дн.», «1,5 мес.», «2 г.». */
    public static function interval(int $days): string
    {
        if ($days < 30) {
            return $days.' дн.';
        }
        if ($days < 365) {
            return self::number($days / 30).' мес.';
        }

        return self::number($days / 365).' г.';
    }

    private static function number(float $value): string
    {
        return str_replace('.', ',', (string) round($value, 1));
    }
}
