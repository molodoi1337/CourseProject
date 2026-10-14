<?php

namespace App\Http\Controllers;

use App\Enums\Level;
use App\Enums\PartOfSpeech;
use App\Models\Category;
use App\Models\Deck;
use App\Models\Language;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Каталог публичных наборов слов (доступен гостям).
 */
class CatalogController extends Controller
{
    private const SORTS = ['title', 'published_at', 'cards_count', 'learners_count'];

    public function index(Request $request): View
    {
        // Сортировка: разрешены только известные поля, иначе — по дате публикации
        $sort = in_array($request->sort, self::SORTS, true) ? $request->sort : 'published_at';
        $dir = $request->dir === 'asc' ? 'asc' : 'desc';
        $levels = array_values(array_intersect((array) $request->input('levels', []), array_column(Level::cases(), 'value')));

        $decks = Deck::published()
            ->with(['language', 'category', 'owner'])
            ->withCount(['cards', 'learners'])
            ->search($request->q)
            ->when($request->filled('language'), fn ($q) => $q->where('language_id', $request->integer('language')))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->integer('category')))
            ->when($levels, fn ($q) => $q->whereIn('level', $levels))
            ->orderBy($sort, $dir)
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('catalog.index', [
            'decks' => $decks,
            'languages' => Language::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'levels' => Level::cases(),
            'selectedLevels' => $levels,
            'studiedIds' => $request->user()?->studiedDecks()->pluck('decks.id')->all() ?? [],
        ]);
    }

    public function show(Request $request, Deck $deck): View
    {
        abort_unless($deck->is_public, 404);

        $sort = in_array($request->sort, ['word', 'created_at'], true) ? $request->sort : 'word';
        $dir = $request->dir === 'desc' ? 'desc' : 'asc';

        $cards = $deck->cards()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('word', 'like', "%{$request->q}%")
                ->orWhere('translation', 'like', "%{$request->q}%")))
            ->when($request->filled('pos'), fn ($q) => $q->where('part_of_speech', $request->pos))
            ->orderBy($sort, $dir)
            ->paginate(20)
            ->withQueryString();

        $deck->load(['language', 'category', 'owner'])->loadCount(['cards', 'learners']);

        return view('catalog.show', [
            'deck' => $deck,
            'cards' => $cards,
            'partsOfSpeech' => PartOfSpeech::cases(),
            'isStudying' => $request->user()?->isStudying($deck) ?? false,
        ]);
    }

    /**
     * Ознакомительная тренировка: до 20 случайных слов, результаты не сохраняются.
     */
    public function demo(Deck $deck): View
    {
        abort_unless($deck->is_public, 404);

        $cards = $deck->cards()->inRandomOrder()->limit(20)->get()->map(fn ($card) => [
            'id' => $card->id,
            'word' => $card->word,
            'transcription' => $card->transcription,
            'translation' => $card->translation,
            'pos' => $card->part_of_speech?->label(),
            'example' => $card->example,
            'example_translation' => $card->example_translation,
            'lang' => $deck->language->code,
            'deck' => $deck->title,
            'is_new' => true,
            'intervals' => null,
        ]);

        return view('study.show', [
            'cards' => $cards,
            'deck' => $deck,
            'demo' => true,
        ]);
    }
}
