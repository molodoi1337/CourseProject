<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deck;
use App\Models\Language;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Модерация каталога публичных наборов.
 */
class DeckController extends Controller
{
    private const SORTS = ['title', 'published_at', 'cards_count', 'learners_count'];

    public function index(Request $request): View
    {
        $sort = in_array($request->sort, self::SORTS, true) ? $request->sort : 'published_at';
        $dir = $request->dir === 'asc' ? 'asc' : 'desc';

        $decks = Deck::published()
            ->with(['language', 'owner'])
            ->withCount(['cards', 'learners'])
            ->search($request->q)
            ->when($request->filled('language'), fn ($q) => $q->where('language_id', $request->integer('language')))
            ->orderBy($sort, $dir)
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.decks.index', ['decks' => $decks, 'languages' => Language::orderBy('name')->get()]);
    }

    public function unpublish(Deck $deck): RedirectResponse
    {
        $deck->update(['is_public' => false, 'published_at' => null]);

        return back()->with('success', "Набор «{$deck->title}» снят с публикации.");
    }

    public function destroy(Deck $deck): RedirectResponse
    {
        $deck->delete();

        return back()->with('success', "Набор «{$deck->title}» удалён.");
    }
}
