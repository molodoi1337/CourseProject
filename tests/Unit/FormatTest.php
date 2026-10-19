<?php

namespace Tests\Unit;

use App\Support\Format;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Модульные тесты форматирования: склонение слов после чисел и запись интервалов.
 */
class FormatTest extends TestCase
{
    #[DataProvider('pluralProvider')]
    public function test_plural_follows_russian_rules(int $number, string $expected): void
    {
        $this->assertSame($expected, Format::plural($number, 'слово', 'слова', 'слов'));
    }

    public static function pluralProvider(): array
    {
        // Классы эквивалентности по последней цифре и граничные значения 11–14
        return [
            '0 слов' => [0, 'слов'],
            '1 слово' => [1, 'слово'],
            '2 слова' => [2, 'слова'],
            '4 слова' => [4, 'слова'],
            '5 слов' => [5, 'слов'],
            '6 слов (ошибка была здесь)' => [6, 'слов'],
            '11 слов' => [11, 'слов'],
            '12 слов' => [12, 'слов'],
            '14 слов' => [14, 'слов'],
            '15 слов' => [15, 'слов'],
            '21 слово' => [21, 'слово'],
            '22 слова' => [22, 'слова'],
            '111 слов' => [111, 'слов'],
            '193 слова' => [193, 'слова'],
        ];
    }

    #[DataProvider('intervalProvider')]
    public function test_interval_is_shown_in_days_months_or_years(int $days, string $expected): void
    {
        $this->assertSame($expected, Format::interval($days));
    }

    public static function intervalProvider(): array
    {
        return [
            '1 день' => [1, '1 дн.'],
            '36 дней' => [36, '36 дн.'],
            '38 дней' => [38, '38 дн.'],
            '59 дней — последний в днях' => [59, '59 дн.'],
            '60 дней — первый в месяцах' => [60, '2 мес.'],
            '95 дней' => [95, '3,2 мес.'],
            '364 дня' => [364, '12,1 мес.'],
            '365 дней' => [365, '1 г.'],
            '548 дней' => [548, '1,5 г.'],
        ];
    }

    public function test_hard_and_good_intervals_look_different(): void
    {
        // Слово с интервалом 15 дней и коэффициентом 2,46: «Трудно» — 15 · 2,32 → 35 дней,
        // «Хорошо» — 15 · 2,46 → 37 дней; раньше обе кнопки показывали «1,2 мес.»
        $this->assertNotSame(Format::interval(35), Format::interval(37));
    }

    #[DataProvider('minutesProvider')]
    public function test_minutes_are_shown_in_hours_when_whole(int $minutes, string $expected): void
    {
        $this->assertSame($expected, Format::minutes($minutes));
    }

    public static function minutesProvider(): array
    {
        return [
            '30 минут' => [30, '30 минут'],
            '1 час' => [60, '1 час'],
            '2 часа (срок сессии по умолчанию)' => [120, '2 часа'],
            '90 минут' => [90, '90 минут'],
            '5 часов' => [300, '5 часов'],
        ];
    }
}
