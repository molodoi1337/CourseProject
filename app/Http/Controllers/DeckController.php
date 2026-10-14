<?php

namespace App\Http\Controllers;

use App\Enums\CardStatus;
use App\Enums\Level;
use App\Enums\PartOfSpeech;
use App\Http\Requests\DeckRequest;
use App\Models\Category;
use App\Models\Deck;
use App\Models\Language;
use App\Models\Review;
use App\Services\StudyQueueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * «Мои наборы»: собственные наборы пользователя и добавленные из каталога.
 */
class DeckController extends Controller
{
    private const SORTS = ['title', 'cards_count', 'due_count', 'last_studied_at'];

    public function index(Request $request): View
    {
        $user = $request->user();
        $sort = in_array($request->sort, self::SORTS, true) ? $request->sort : 'title';
        $dir = $request->dir === 'desc' ? 'desc' : 'asc';
        $isDue = fn ($p) => $p->where('user_id', $user->id)->where('due_at', '<=', now());

        $decks = Deck::query()
            ->whereHas('learners', fn ($q) => $q->whereKey($user->id))
            ->with(['language', 'category'])
            ->withCount(['cards', 'cards as due_count' => fn ($q) => $q->whereHas('progress', $isDue)])
            ->addSelect(['last_studied_at' => Review::selectRaw('MAX(reviewed_at)')
                ->join('cards', 'cards.id', '=', 'reviews.card_id')
                ->whereColumn('cards.deck_id', 'decks.id')
                ->where('reviews.user_id', $user->id)])
            ->search($request->q)
            ->when($request->filled('language'), fn ($q) => $q->where('language_id', $request->integer('language')))
            ->when($request->boolean('has_due'), fn ($q) => $q->whereHas('cards.progress', $isDue))
            ->orderBy($sort, $dir)
            ->orderBy('decks.id')
            ->paginate(20)
            ->withQueryString();

        return view('decks.index', [
            'decks' => $decks,
            'languages' => Language::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('decks.create', $this->formData(new Deck(['is_public' => false])));
    }

    public function store(DeckRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['published_at'] = $data['is_public'] ? now() : null;

        $deck = $request->user()->decks()->create($data);
        $request->user()->studiedDecks()->attach($deck->id);

        return redirect()->route('decks.show', $deck)->with('success', 'Набор создан. Добавьте в него слова вручную или импортируйте из файла.');
    }

    public function show(Request $request, Deck $deck, StudyQueueService $queue): View
    {
        Gate::authorize('view', $deck);
        $user = $request->user();

        $sort = in_array($request->sort, ['word', 'created_at', 'due_at'], true) ? $request->sort : 'created_at';
        $dir = $request->dir === 'desc' ? 'desc' : 'asc';
        $status = CardStatus::tryFrom((string) $request->status);

        // Слова набора вместе с прогрессом текущего пользователя (LEFT JOIN: у новых слов прогресса нет)
        $cards = $deck->cards()
            ->leftJoin('card_progress as p', fn ($j) => $j->on('p.card_id', '=', 'cards.id')->where('p.user_id', '=', $user->id))
            ->select('cards.*', 'p.interval_days', 'p.due_at', 'p.ease_factor')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('cards.word', 'like', "%{$request->q}%")
                ->orWhere('cards.translation', 'like', "%{$request->q}%")))
            ->when($status === CardStatus::New, fn ($q) => $q->whereNull('p.id'))
            ->when($status === CardStatus::Learning, fn ($q) => $q->where('p.interval_days', '<', CardStatus::LEARNED_INTERVAL))
            ->when($status === CardStatus::Learned, fn ($q) => $q->where('p.interval_days', '>=', CardStatus::LEARNED_INTERVAL))
            ->when($request->boolean('due'), fn ($q) => $q->where('p.due_at', '<=', now()))
            ->when($request->filled('pos'), fn ($q) => $q->where('cards.part_of_speech', $request->pos))
            ->orderBy($sort === 'due_at' ? 'p.due_at' : 'cards.'.$sort, $dir)
            ->orderBy('cards.id')
            ->paginate(20)
            ->withQueryString();

        $deck->load(['language', 'category', 'owner'])->loadCount('cards');

        return view('decks.show', [
            'deck' => $deck,
            'cards' => $cards,
            'partsOfSpeech' => PartOfSpeech::cases(),
            'statuses' => CardStatus::cases(),
            'isOwner' => $deck->isOwnedBy($user),
            'isStudying' => $user->isStudying($deck),
            'due' => $queue->dueCount($user, $deck),
            'new' => $queue->newCount($user, $deck),
        ]);
    }

    public function edit(Deck $deck): View
    {
        Gate::authorize('update', $deck);

        return view('decks.edit', $this->formData($deck));
    }

    public function update(DeckRequest $request, Deck $deck): RedirectResponse
    {
        Gate::authorize('update', $deck);
        $data = $request->validated();

        // Дата публикации ставится при первой публикации и сбрасывается при снятии с публикации
        $data['published_at'] = $data['is_public'] ? ($deck->published_at ?? now()) : null;
        $deck->update($data);

        return redirect()->route('decks.show', $deck)->with('success', 'Набор сохранён.');
    }

    public function destroy(Deck $deck): RedirectResponse
    {
        Gate::authorize('delete', $deck);
        $deck->delete();

        return redirect()->route('decks.index')->with('success', "Набор «{$deck->title}» удалён.");
    }

    public function addToStudy(Request $request, Deck $deck): RedirectResponse
    {
        Gate::authorize('study', $deck);
        $request->user()->studiedDecks()->syncWithoutDetaching([$deck->id]);

        return back()->with('success', "Набор «{$deck->title}» добавлен в «Мои наборы».");
    }

    public function removeFromStudy(Request $request, Deck $deck): RedirectResponse
    {
        if ($deck->isOwnedBy($request->user())) {
            return back()->with('error', 'Собственный набор нельзя убрать из изучаемых — его можно только удалить.');
        }

        $request->user()->studiedDecks()->detach($deck->id);

        return redirect()->route('decks.index')->with('success', "Набор «{$deck->title}» убран из «Моих наборов». Прогресс сохранён.");
    }

    private function formData(Deck $deck): array
    {
        return [
            'deck' => $deck,
            'languages' => Language::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'levels' => Level::cases(),
        ];
    }
}
