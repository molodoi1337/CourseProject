<?php

namespace App\Enums;

/**
 * Оценка ответа на тренировке (кнопки под карточкой).
 */
enum Rating: int
{
    case Again = 1;
    case Hard = 2;
    case Good = 3;
    case Easy = 4;

    /**
     * Качество вспоминания q по шкале алгоритма SM-2 (от 0 до 5).
     */
    public function quality(): int
    {
        return match ($this) {
            self::Again => 1,
            self::Hard => 3,
            self::Good => 4,
            self::Easy => 5,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Again => 'Снова',
            self::Hard => 'Трудно',
            self::Good => 'Хорошо',
            self::Easy => 'Легко',
        };
    }

    /**
     * Ответ считается правильным, если слово удалось вспомнить (q >= 3).
     */
    public function isCorrect(): bool
    {
        return $this->quality() >= 3;
    }
}
