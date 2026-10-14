<?php

namespace App\Enums;

/**
 * Уровень владения языком по шкале CEFR.
 */
enum Level: string
{
    case A1 = 'A1';
    case A2 = 'A2';
    case B1 = 'B1';
    case B2 = 'B2';
    case C1 = 'C1';
    case C2 = 'C2';

    public function label(): string
    {
        return match ($this) {
            self::A1 => 'A1 — начальный',
            self::A2 => 'A2 — элементарный',
            self::B1 => 'B1 — средний',
            self::B2 => 'B2 — выше среднего',
            self::C1 => 'C1 — продвинутый',
            self::C2 => 'C2 — профессиональный',
        };
    }
}
