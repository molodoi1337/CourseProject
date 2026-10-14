<?php

namespace App\Enums;

/**
 * Статус изучения карточки пользователем.
 */
enum CardStatus: string
{
    case New = 'new';
    case Learning = 'learning';
    case Learned = 'learned';

    /** С какого интервала (в днях) слово считается выученным. */
    public const LEARNED_INTERVAL = 21;

    public static function fromInterval(?int $intervalDays): self
    {
        if ($intervalDays === null) {
            return self::New;
        }

        return $intervalDays >= self::LEARNED_INTERVAL ? self::Learned : self::Learning;
    }

    public function label(): string
    {
        return match ($this) {
            self::New => 'Новое',
            self::Learning => 'Изучается',
            self::Learned => 'Выучено',
        };
    }

    /** Цвет значка статуса в интерфейсе. */
    public function badge(): string
    {
        return match ($this) {
            self::New => 'neutral',
            self::Learning => 'warning',
            self::Learned => 'success',
        };
    }
}
