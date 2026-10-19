<?php

namespace App\Services\Srs;

use App\Enums\Rating;
use App\Models\Card;
use App\Models\CardProgress;
use App\Models\Review;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Обработка ответа пользователя на тренировке:
 * пересчёт параметров карточки и запись в журнал повторений.
 */
class ReviewService
{
    public function __construct(private SchedulerInterface $scheduler) {}

    public function review(User $user, Card $card, Rating $rating, ?CarbonInterface $now = null): CardProgress
    {
        $now ??= now();

        // Обе записи сохраняются в одной транзакции: либо обе, либо ни одной
        return DB::transaction(function () use ($user, $card, $rating, $now) {
            $progress = CardProgress::firstOrNew(['user_id' => $user->id, 'card_id' => $card->id]);
            $review = $this->apply($progress, $rating, $now);
            $progress->save();
            $review->save();

            return $progress;
        });
    }

    /**
     * Пересчёт параметров карточки по оценке. Возвращает запись журнала повторений;
     * ни карточка, ни запись здесь не сохраняются: ученик хранит их в базе данных, гость — в сессии.
     */
    public function apply(CardProgress $progress, Rating $rating, CarbonInterface $now): Review
    {
        $before = $this->stateOf($progress);
        $after = $this->scheduler->schedule($before, $rating);

        if ($rating === Rating::Again && $before->repetitions > 0) {
            $progress->lapses++;
        }

        $progress->fill([
            'repetitions' => $after->repetitions,
            'interval_days' => $after->intervalDays,
            'ease_factor' => $after->easeFactor,
            'due_at' => $now->copy()->addDays($after->intervalDays),
            'last_reviewed_at' => $now,
        ]);

        return new Review([
            'user_id' => $progress->user_id,
            'card_id' => $progress->card_id,
            'rating' => $rating,
            'interval_before' => $before->intervalDays,
            'interval_after' => $after->intervalDays,
            'ease_factor_after' => $after->easeFactor,
            'reviewed_at' => $now,
        ]);
    }

    /**
     * Интервалы (в днях), которые получит карточка при каждой из оценок.
     * Показываются под кнопками на экране тренировки.
     *
     * @return array<int, int> оценка => интервал
     */
    public function previewIntervals(?CardProgress $progress): array
    {
        $state = $this->stateOf($progress);
        $result = [];
        foreach (Rating::cases() as $rating) {
            $result[$rating->value] = $this->scheduler->schedule($state, $rating)->intervalDays;
        }

        return $result;
    }

    private function stateOf(?CardProgress $progress): CardState
    {
        // У новой карточки параметров ещё нет
        if ($progress?->ease_factor === null) {
            return CardState::initial();
        }

        return new CardState($progress->repetitions, $progress->interval_days, $progress->ease_factor);
    }
}
