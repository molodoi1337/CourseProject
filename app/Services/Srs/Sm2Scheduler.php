<?php

namespace App\Services\Srs;

use App\Enums\Rating;

/**
 * Алгоритм интервального повторения SM-2 (П. Возняк, SuperMemo, 1987).
 *
 * 1. Если качество ответа q < 3 — повторения начинаются заново: n = 0, I = 1 день,
 *    коэффициент лёгкости EF не меняется.
 * 2. Иначе EF пересчитывается: EF' = EF + (0,1 − (5 − q) · (0,08 + (5 − q) · 0,02)), но не меньше 1,3.
 * 3. Интервал: I(1) = 1 день, I(2) = 6 дней, I(n) = I(n − 1) · EF', округление вверх.
 */
final class Sm2Scheduler implements SchedulerInterface
{
    public const MIN_EASE_FACTOR = 1.3;

    public const FIRST_INTERVAL = 1;

    public const SECOND_INTERVAL = 6;

    public function schedule(CardState $state, Rating $rating): CardState
    {
        $q = $rating->quality();

        // Шаг 1: слово не вспомнили — начинаем заново
        if ($q < 3) {
            return new CardState(0, self::FIRST_INTERVAL, $state->easeFactor);
        }

        // Шаг 2: корректируем коэффициент лёгкости
        $easeFactor = $this->nextEaseFactor($state->easeFactor, $q);

        // Шаг 3: рассчитываем интервал
        $repetitions = $state->repetitions + 1;
        $interval = match ($repetitions) {
            1 => self::FIRST_INTERVAL,
            2 => self::SECOND_INTERVAL,
            // round(…, 6) убирает погрешность вычислений с плавающей точкой перед округлением вверх
            default => (int) ceil(round($state->intervalDays * $easeFactor, 6)),
        };

        return new CardState($repetitions, $interval, $easeFactor);
    }

    public function nextEaseFactor(float $easeFactor, int $q): float
    {
        $ef = $easeFactor + (0.1 - (5 - $q) * (0.08 + (5 - $q) * 0.02));

        return round(max(self::MIN_EASE_FACTOR, $ef), 2);
    }
}
