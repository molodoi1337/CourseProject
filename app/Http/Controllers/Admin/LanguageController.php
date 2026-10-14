<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Language;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Справочник изучаемых языков.
 */
class LanguageController extends Controller
{
    public function index(Request $request): View
    {
        $sort = in_array($request->sort, ['code', 'name', 'decks_count'], true) ? $request->sort : 'name';
        $dir = $request->dir === 'desc' ? 'desc' : 'asc';

        $items = Language::query()
            ->withCount('decks')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$request->q}%")
                ->orWhere('code', 'like', "%{$request->q}%")))
            ->orderBy($sort, $dir)
            ->paginate(20)
            ->withQueryString();

        return view('admin.dictionaries.index', ['items' => $items] + $this->meta());
    }

    public function store(Request $request): RedirectResponse
    {
        $language = Language::create($request->validate($this->rules()));

        return back()->with('success', "Язык «{$language->name}» добавлен.");
    }

    public function edit(Language $language): View
    {
        return view('admin.dictionaries.edit', ['item' => $language] + $this->meta());
    }

    public function update(Request $request, Language $language): RedirectResponse
    {
        $language->update($request->validate($this->rules($language)));

        return redirect()->route('admin.languages.index')->with('success', "Язык «{$language->name}» сохранён.");
    }

    public function destroy(Language $language): RedirectResponse
    {
        // Язык нельзя удалить, пока на нём есть наборы (ограничение внешнего ключа в БД)
        if ($language->decks()->exists()) {
            return back()->with('error', "Язык «{$language->name}» используется в наборах слов, удалить его нельзя.");
        }

        $language->delete();

        return back()->with('success', "Язык «{$language->name}» удалён.");
    }

    private function rules(?Language $language = null): array
    {
        return [
            'code' => ['required', 'string', 'max:5', 'regex:/^[a-z]{2,3}$/', Rule::unique('languages')->ignore($language)],
            'name' => ['required', 'string', 'max:50', Rule::unique('languages')->ignore($language)],
        ];
    }

    /** Общие параметры представлений справочника. */
    private function meta(): array
    {
        return ['route' => 'admin.languages', 'title' => 'Языки', 'single' => 'язык', 'hasCode' => true];
    }
}
