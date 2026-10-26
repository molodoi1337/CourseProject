<?php

namespace App\Services;

use App\Models\Card;
use App\Models\CardProgress;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Формирование очереди карточек для тренировки.
 */
class StudyQueueService
{
    /** Ограничение на число карточек к повторению за одну тренировку. */
    public const MAX_DUE = 200;

    /** Сколько новых слов добавляет кнопка «Учить ещё» сверх дневного лимита. */
    public const EXTRA_NEW = 10;

    /**
     * Очередь: сначала карточки, срок повторения которых наступил,
     * затем новые карточки в пределах дневного лимита пользователя.
     * $extraNew — новые слова сверх лимита, если пользователь сам попросил учить ещё.
     *
     * @return Collection<int, Card>
     */
    public function queue(User $user, ?Deck $deck = null, int $extraNew = 0): Collection
    {
        $deckIds = $this->deckIds($user, $deck);

        $due = $this->cardsWithProgress($user, $deckIds)
            ->where('card_progress.due_at', '<=', now())
            ->orderBy('card_progress.due_at')
            ->limit(self::MAX_DUE)
            ->get();

        $new = $this->newCards($user, $deckIds)
            ->orderBy('cards.deck_id')
            ->orderBy('cards.id')
            ->limit($this->newCardsLeftToday($user) + $extraNew)
            ->get();

        return $due->concat($new)->values();
    }

    /** Сколько новых слов пользователь ещё может начать сегодня. */
    public function newCardsLeftToday(User $user): int
    {
        return max(0, $user->daily_new_limit - $this->startedToday($user));
    }

    /** Сколько новых слов пользователь начал учить сегодня. */
    public function startedToday(User $user): int
    {
        return CardProgress::where('user_id', $user->id)
            ->where('created_at', '>=', today())
            ->count();
    }

    /** Количество карточек к повторению на текущий момент. */
    public function dueCount(User $user, ?Deck $deck = null): int
    {
        return $this->cardsWithProgress($user, $this->deckIds($user, $deck))
            ->where('card_progress.due_at', '<=', now())
            ->count();
    }

    /** Количество новых карточек, доступных сегодня. */
    public function newCount(User $user, ?Deck $deck = null): int
    {
        $available = $this->newCards($user, $this->deckIds($user, $deck))->count();

        return min($available, $this->newCardsLeftToday($user));
    }

    /** Сколько новых слов осталось в наборах без учёта дневного лимита. */
    public function availableNewCount(User $user, ?Deck $deck = null): int
    {
        return $this->newCards($user, $this->deckIds($user, $deck))->count();
    }

    private function deckIds(User $user, ?Deck $deck): array
    {
        return $deck ? [$deck->id] : $user->studiedDecks()->pluck('decks.id')->all();
    }

    private function cardsWithProgress(User $user, array $deckIds): Builder
    {
        return Card::query()
            ->select('cards.*')
            ->join('card_progress', function ($join) use ($user) {
                $join->on('card_progress.card_id', '=', 'cards.id')
                    ->where('card_progress.user_id', '=', $user->id);
            })
            ->whereIn('cards.deck_id', $deckIds)
            ->with(['deck.language']);
    }

    private function newCards(User $user, array $deckIds): Builder
    {
        return Card::query()
            ->whereIn('cards.deck_id', $deckIds)
            ->whereDoesntHave('progress', fn (Builder $q) => $q->where('user_id', $user->id))
            ->with(['deck.language']);
    }
}
