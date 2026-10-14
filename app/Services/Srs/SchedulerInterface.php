<?php

namespace App\Services\Srs;

use App\Enums\Rating;

/**
 * Алгоритм планирования повторений (паттерн «Стратегия»).
 * Остальной код работает только с этим интерфейсом, поэтому алгоритм
 * можно заменить (например, на FSRS), не меняя контроллеры и сервисы.
 */
interface SchedulerInterface
{
    /**
     * Рассчитывает новое состояние карточки по оценке ответа.
     */
    public function schedule(CardState $state, Rating $rating): CardState;
}
