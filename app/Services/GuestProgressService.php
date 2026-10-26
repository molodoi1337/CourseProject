<?php

namespace App\Services;

use App\Enums\Rating;
use App\Models\Card;
use App\Models\CardProgress;
use App\Models\Deck;
use App\Models\Review;
use App\Models\User;
use App\Services\Srs\ReviewService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Прогресс гостя: учить слова можно без регистрации.
 *
 * Параметры карточек и журнал ответов гостя хранятся не в базе данных, а в сессии,
 * поэтому пропадают, когда сессия истекает (SESSION_LIFETIME минут без занятий).
 * При регистрации или входе прогресс переносится в учётную запись.
 */
class GuestProgressService
{
    private const KEY = 'guest_progress';

    /** Новых слов в день — как у ученика по умолчанию. */
    public const DAILY_NEW_LIMIT = 10;

    public function __construct(private ReviewService $reviews) {}

    /**
     * Ответ гостя: тот же расчёт SM-2, что и у ученика, но результат записывается в сессию.
     */
    public function review(Card $card, Rating $rating): CardProgress
    {
        $data = $this->data();
        $progress = $this->progress()->get($card->id) ?? new CardProgress(['card_id' => $card->id]);
        $now = now();

        $review = $this->reviews->apply($progress, $rating, $now);
        $progress->created_at ??= $now; // начало изучения слова: по нему считается дневной лимит

        $data['cards'][$card->id] = $progress->getAttributes();
        $data['reviews'][] = $review->getAttributes();
        session()->put(self::KEY, $data);

        return $progress;
    }

    /**
     * Очередь тренировки по набору: сначала слова, которые пора повторить, затем новые в пределах дневного лимита.
     *
     * @return Collection<int, Card>
     */
    public function queue(Deck $deck, int $extraNew = 0): Collection
    {
        $progress = $this->progress();

        $due = $deck->cards()->whereIn('id', $progress->keys())->with('deck.language')->get()
            ->filter(fn (Card $card) => $progress[$card->id]->isDue())
            ->sortBy(fn (Card $card) => $progress[$card->id]->due_at)
            ->take(StudyQueueService::MAX_DUE);

        $new = $deck->cards()->whereNotIn('id', $progress->keys())->with('deck.language')
            ->orderBy('id')
            ->limit($this->newCardsLeftToday() + $extraNew)
            ->get();

        return $due->concat($new)->values();
    }

    /** Сколько новых слов осталось в наборе без учёта дневного лимита. */
    public function availableNewCount(Deck $deck): int
    {
        return $deck->cards()->whereNotIn('id', $this->progress()->keys())->count();
    }

    /**
     * Прогресс по всем словам, которые гость начал учить.
     *
     * @return Collection<int, CardProgress> номер карточки => прогресс
     */
    public function progress(): Collection
    {
        return collect($this->data()['cards'])
            ->map(fn (array $attributes) => (new CardProgress)->setRawAttributes($attributes));
    }

    /** Сколько слов гость начал учить. */
    public function wordsCount(): int
    {
        return count($this->data()['cards']);
    }

    /**
     * Наборы, по которым гость занимался, со счётчиками для главной страницы и каталога.
     *
     * @return Collection<int, Deck> у каждого набора поля started (начато слов) и due (пора повторить)
     */
    public function decks(): Collection
    {
        $progress = $this->progress();
        $cards = Card::whereIn('id', $progress->keys())->pluck('deck_id', 'id');

        return Deck::published()->whereIn('id', $cards->unique())->with('language')->withCount('cards')->get()
            ->each(function (Deck $deck) use ($cards, $progress) {
                $ids = $cards->filter(fn ($deckId) => $deckId == $deck->id)->keys();
                $deck->started = $ids->count();
                $deck->due = $ids->filter(fn ($id) => $progress[$id]->isDue())->count();
            });
    }

    public function newCardsLeftToday(): int
    {
        return max(0, self::DAILY_NEW_LIMIT - $this->startedToday());
    }

    /** Сколько новых слов гость начал учить сегодня. */
    public function startedToday(): int
    {
        return $this->progress()->filter(fn (CardProgress $p) => $p->created_at->gte(today()))->count();
    }

    /**
     * Перенос прогресса в учётную запись после регистрации или входа.
     * Если слово уже есть в учётной записи, остаётся прогресс учётной записи.
     * Слова из наборов, которые за это время скрыли из каталога, не переносятся.
     *
     * @return int сколько слов перенесено
     */
    public function transferTo(User $user): int
    {
        $data = session()->pull(self::KEY);
        if (empty($data['cards'])) {
            return 0;
        }

        $cards = Card::whereIn('id', array_keys($data['cards']))
            ->whereHas('deck', fn ($q) => $q->published())
            ->whereDoesntHave('progress', fn ($q) => $q->where('user_id', $user->id))
            ->pluck('deck_id', 'id');

        DB::transaction(function () use ($user, $data, $cards) {
            $user->studiedDecks()->syncWithoutDetaching($cards->unique()->values());

            foreach ($cards->keys() as $cardId) {
                (new CardProgress)->forceFill(['user_id' => $user->id] + $data['cards'][$cardId])->save();
            }
            foreach ($data['reviews'] as $review) {
                if ($cards->has($review['card_id'])) {
                    (new Review)->forceFill(array_merge($review, ['user_id' => $user->id]))->save();
                }
            }
        });

        return $cards->count();
    }

    private function data(): array
    {
        return session(self::KEY, ['cards' => [], 'reviews' => []]);
    }
}
