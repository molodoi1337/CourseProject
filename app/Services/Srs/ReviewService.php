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
            ])->save();

            Review::create([
                'user_id' => $user->id,
                'card_id' => $card->id,
                'rating' => $rating,
                'interval_before' => $before->intervalDays,
                'interval_after' => $after->intervalDays,
                'ease_factor_after' => $after->easeFactor,
                'reviewed_at' => $now,
            ]);

            return $progress;
        });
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
        if ($progress === null || ! $progress->exists) {
            return CardState::initial();
        }

        return new CardState($progress->repetitions, $progress->interval_days, $progress->ease_factor);
    }
}
