<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Справочник тематических категорий.
 */
class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $sort = in_array($request->sort, ['name', 'decks_count'], true) ? $request->sort : 'name';
        $dir = $request->dir === 'desc' ? 'desc' : 'asc';

        $items = Category::query()
            ->withCount('decks')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', "%{$request->q}%"))
            ->orderBy($sort, $dir)
            ->paginate(20)
            ->withQueryString();

        return view('admin.dictionaries.index', ['items' => $items] + $this->meta());
    }

    public function store(Request $request): RedirectResponse
    {
        $category = Category::create($request->validate($this->rules()));

        return back()->with('success', "Категория «{$category->name}» добавлена.");
    }

    public function edit(Category $category): View
    {
        return view('admin.dictionaries.edit', ['item' => $category] + $this->meta());
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($request->validate($this->rules($category)));

        return redirect()->route('admin.categories.index')->with('success', "Категория «{$category->name}» сохранена.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        // У наборов этой категории поле категории станет пустым (ON DELETE SET NULL)
        $category->delete();

        return back()->with('success', "Категория «{$category->name}» удалена.");
    }

    private function rules(?Category $category = null): array
    {
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('categories')->ignore($category)],
        ];
    }

    private function meta(): array
    {
        return ['route' => 'admin.categories', 'title' => 'Категории', 'single' => 'категорию', 'hasCode' => false];
    }
}
