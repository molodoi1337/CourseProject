<?php

namespace App\Services\Srs;

/**
 * Состояние карточки для алгоритма планирования повторений.
 * Неизменяемый объект: алгоритм не меняет его, а возвращает новое состояние.
 */
final readonly class CardState
{
    public const INITIAL_EASE_FACTOR = 2.5;

    public function __construct(
        public int $repetitions,   // n — успешных повторений подряд
        public int $intervalDays,  // I — интервал до следующего повторения, дней
        public float $easeFactor,  // EF — коэффициент лёгкости
    ) {}

    /** Состояние новой карточки, которая ещё ни разу не повторялась. */
    public static function initial(): self
    {
        return new self(0, 0, self::INITIAL_EASE_FACTOR);
    }
}
