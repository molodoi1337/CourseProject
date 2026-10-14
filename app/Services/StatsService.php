<?php

namespace App\Services;

use App\Enums\CardStatus;
use App\Enums\Rating;
use App\Models\Card;
use App\Models\CardProgress;
use App\Models\Review;
use App\Models\User;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/**
 * Статистика обучения пользователя для страницы статистики и отчётов.
 */
class StatsService
{
    /**
     * Количество слов в изучаемых наборах по статусам изучения.
     *
     * @return array<string, int> статус => количество
     */
    public function statusCounts(User $user): array
    {
        $deckIds = $user->studiedDecks()->pluck('decks.id');
        $total = Card::whereIn('deck_id', $deckIds)->count();

        $progress = CardProgress::query()
            ->where('user_id', $user->id)
            ->whereHas('card', fn ($q) => $q->whereIn('deck_id', $deckIds));

        $learned = (clone $progress)->where('interval_days', '>=', CardStatus::LEARNED_INTERVAL)->count();
        $learning = (clone $progress)->where('interval_days', '<', CardStatus::LEARNED_INTERVAL)->count();

        return [
            CardStatus::New->value => max(0, $total - $learned - $learning),
            CardStatus::Learning->value => $learning,
            CardStatus::Learned->value => $learned,
        ];
    }

    /**
     * Количество повторений и правильных ответов по дням за период.
     *
     * @return Collection<string, array{total: int, correct: int}> дата Y-m-d => значения
     */
    public function reviewsByDay(User $user, CarbonInterface $from, CarbonInterface $to): Collection
    {
        $rows = Review::query()
            ->where('user_id', $user->id)
            ->whereBetween('reviewed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->selectRaw('DATE(reviewed_at) as day, COUNT(*) as total, SUM(CASE WHEN rating > ? THEN 1 ELSE 0 END) as correct', [Rating::Again->value])
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        return collect(CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()))
            ->mapWithKeys(function ($date) use ($rows) {
                $row = $rows->get($date->format('Y-m-d'));

                return [$date->format('Y-m-d') => [
                    'total' => (int) ($row->total ?? 0),
                    'correct' => (int) ($row->correct ?? 0),
                ]];
            });
    }

    /**
     * Прогноз: сколько карточек нужно будет повторить в каждый из следующих дней.
     * Просроченные карточки относятся к сегодняшнему дню.
     *
     * @return Collection<string, int>
     */
    public function forecast(User $user, int $days = 14): Collection
    {
        $deckIds = $user->studiedDecks()->pluck('decks.id');
        $end = today()->addDays($days - 1)->endOfDay();

        $dates = CardProgress::query()
            ->where('user_id', $user->id)
            ->whereHas('card', fn ($q) => $q->whereIn('deck_id', $deckIds))
            ->where('due_at', '<=', $end)
            ->pluck('due_at');

        $counts = $dates->countBy(fn ($dueAt) => $dueAt->lt(today()) ? today()->format('Y-m-d') : $dueAt->format('Y-m-d'));

        return collect(CarbonPeriod::create(today(), $end->copy()->startOfDay()))
            ->mapWithKeys(fn ($date) => [$date->format('Y-m-d') => (int) $counts->get($date->format('Y-m-d'), 0)]);
    }

    /**
     * Сводные показатели за период.
     *
     * @return array{reviews: int, correct: int, accuracy: int, days_active: int}
     */
    public function summary(User $user, CarbonInterface $from, CarbonInterface $to): array
    {
        $byDay = $this->reviewsByDay($user, $from, $to);
        $reviews = $byDay->sum('total');
        $correct = $byDay->sum('correct');

        return [
            'reviews' => $reviews,
            'correct' => $correct,
            'accuracy' => $reviews > 0 ? (int) round($correct * 100 / $reviews) : 0,
            'days_active' => $byDay->filter(fn ($d) => $d['total'] > 0)->count(),
        ];
    }

    /**
     * Самые трудные слова: чаще всего забывались и имеют наименьший коэффициент лёгкости.
     *
     * @return Collection<int, CardProgress>
     */
    public function hardestWords(User $user, int $limit = 10): Collection
    {
        return CardProgress::query()
            ->where('user_id', $user->id)
            ->where(fn ($q) => $q->where('lapses', '>', 0)->orWhere('ease_factor', '<', 2.5))
            ->with('card.deck')
            ->orderByDesc('lapses')
            ->orderBy('ease_factor')
            ->limit($limit)
            ->get();
    }

    /** Количество дней подряд (включая сегодня или вчера), в которые были тренировки. */
    public function streak(User $user): int
    {
        $days = Review::query()
            ->where('user_id', $user->id)
            ->where('reviewed_at', '>=', today()->subDays(365))
            ->selectRaw('DATE(reviewed_at) as day')
            ->distinct()
            ->pluck('day')
            ->flip();

        $date = $days->has(today()->format('Y-m-d')) ? today() : today()->subDay();
        $streak = 0;
        while ($days->has($date->format('Y-m-d'))) {
            $streak++;
            $date = $date->subDay();
        }

        return $streak;
    }
}
