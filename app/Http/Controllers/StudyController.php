<?php

namespace App\Http\Controllers;

use App\Enums\Rating;
use App\Models\Card;
use App\Models\CardProgress;
use App\Models\Deck;
use App\Services\Srs\ReviewService;
use App\Services\StudyQueueService;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Тренировка слов по алгоритму интервального повторения.
 */
class StudyController extends Controller
{
    public function __construct(private ReviewService $reviews) {}

    /**
     * Страница тренировки по одному набору или по всем изучаемым наборам.
     */
    public function show(Request $request, StudyQueueService $queue, ?Deck $deck = null): View
    {
        $user = $request->user();
        if ($deck !== null) {
            abort_unless($user->isStudying($deck), 403, 'Добавьте набор в «Мои наборы», чтобы тренироваться по нему.');
        }

        $cards = $queue->queue($user, $deck);
        $progress = CardProgress::where('user_id', $user->id)
            ->whereIn('card_id', $cards->pluck('id'))
            ->get()
            ->keyBy('card_id');

        return view('study.show', [
            'cards' => $cards->map(fn (Card $card) => $this->payload($card, $progress->get($card->id))),
            'deck' => $deck,
            'demo' => false,
        ]);
    }

    /**
     * Сохранение ответа (вызывается из браузера без перезагрузки страницы).
     */
    public function review(Request $request, Card $card): JsonResponse
    {
        $data = $request->validate(['rating' => ['required', Rule::enum(Rating::class)]]);
        $user = $request->user();
        abort_unless($user->isStudying($card->deck), 403);

        $progress = $this->reviews->review($user, $card, Rating::from((int) $data['rating']));

        return response()->json([
            'interval_days' => $progress->interval_days,
            'due' => $progress->due_at->translatedFormat('j F Y'),
            'intervals' => $this->intervalLabels($progress),
        ]);
    }

    private function payload(Card $card, ?CardProgress $progress): array
    {
        return [
            'id' => $card->id,
            'word' => $card->word,
            'transcription' => $card->transcription,
            'translation' => $card->translation,
            'pos' => $card->part_of_speech?->label(),
            'example' => $card->example,
            'example_translation' => $card->example_translation,
            'lang' => $card->deck->language->code,
            'deck' => $card->deck->title,
            'is_new' => $progress === null,
            'intervals' => $this->intervalLabels($progress),
            'review_url' => route('study.review', $card),
        ];
    }

    /** Подписи под кнопками оценки: через сколько карточка будет показана снова. */
    private function intervalLabels(?CardProgress $progress): array
    {
        return array_map(Format::interval(...), $this->reviews->previewIntervals($progress));
    }
}
