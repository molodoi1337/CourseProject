<?php

namespace App\Support;

/**
 * Форматирование значений для вывода в интерфейсе.
 */
class Format
{
    /**
     * Интервал повторения в коротком виде: «6 дн.», «38 дн.», «3,2 мес.», «1,5 г.».
     * До двух месяцев интервал выводится в днях: иначе близкие интервалы «Трудно» и «Хорошо»
     * (например, 35 и 37 дней) округлялись бы до одинаковых «1,2 мес.».
     */
    public static function interval(int $days): string
    {
        if ($days < 60) {
            return $days.' дн.';
        }
        if ($days < 365) {
            return self::number($days / 30).' мес.';
        }

        return self::number($days / 365).' г.';
    }

    /**
     * Форма слова после числа по правилам русского языка: 1 слово, 2 слова, 5 слов, 11 слов, 21 слово.
     * Функция trans_choice() для строк, которых нет в файлах перевода, берёт правило резервного
     * языка (английского) и выводит «6 слова», поэтому правило записано явно.
     */
    public static function plural(int $number, string $one, string $few, string $many): string
    {
        $lastTwo = abs($number) % 100;
        if ($lastTwo >= 11 && $lastTwo <= 14) {
            return $many;
        }

        return match ($lastTwo % 10) {
            1 => $one,
            2, 3, 4 => $few,
            default => $many,
        };
    }

    /**
     * Продолжительность в минутах: «30 минут», «2 часа», «5 часов».
     */
    public static function minutes(int $minutes): string
    {
        if ($minutes % 60 !== 0) {
            return $minutes.' '.self::plural($minutes, 'минуту', 'минуты', 'минут');
        }
        $hours = intdiv($minutes, 60);

        return $hours.' '.self::plural($hours, 'час', 'часа', 'часов');
    }

    private static function number(float $value): string
    {
        return str_replace('.', ',', (string) round($value, 1));
    }
}
