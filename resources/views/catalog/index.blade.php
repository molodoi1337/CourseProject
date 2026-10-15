<x-layouts.app title="Каталог наборов">
    @guest
        <div class="mb-4 flex items-start gap-3 rounded-md border border-primary/30 bg-primary-soft px-4 py-3 text-sm text-ink">
            <x-icon name="info" class="mt-0.5 text-primary" />
            <span>Вы можете посмотреть слова и попробовать тренировку без регистрации. Чтобы сохранять прогресс, <a href="{{ route('register') }}">зарегистрируйтесь</a>.</span>
        </div>
    @endguest

    <x-filter-bar :reset="route('catalog.index')">
        <x-search-input placeholder="Название или описание" />
        <div class="w-44">
            <label class="label" for="language">Язык</label>
            <select id="language" name="language" class="input">
                <option value="">Все языки</option>
                @foreach ($languages as $language)
                    <option value="{{ $language->id }}" @selected(request('language') == $language->id)>{{ $language->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-52">
            <label class="label" for="category">Категория</label>
            <select id="category" name="category" class="input">
                <option value="">Все категории</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <fieldset>
            <legend class="label">Уровень</legend>
            <div class="flex h-9 items-center gap-3">
                @foreach ($levels as $level)
                    <label class="flex items-center gap-1 text-sm" title="{{ $level->label() }}">
                        <input type="checkbox" name="levels[]" value="{{ $level->value }}" class="checkbox" @checked(in_array($level->value, $selectedLevels))>
                        {{ $level->value }}
                    </label>
                @endforeach
            </div>
        </fieldset>
    </x-filter-bar>

    <div class="card overflow-x-auto">
        @if ($decks->isEmpty())
            <x-empty icon="search" text="Наборы не найдены. Измените условия поиска или сбросьте фильтры." />
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th><x-sort-link column="title" label="Название" /></th>
                        <th>Язык</th>
                        <th>Уровень</th>
                        <th>Категория</th>
                        <th class="text-right"><x-sort-link column="cards_count" label="Слов" /></th>
                        <th class="text-right"><x-sort-link column="learners_count" label="Изучают" /></th>
                        <th><x-sort-link column="published_at" label="Опубликован" :default="true" default-dir="desc" /></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($decks as $deck)
                        <tr>
                            <td class="min-w-64">
                                <a href="{{ route('catalog.show', $deck) }}" class="font-medium">{{ $deck->title }}</a>
                                <div class="line-clamp-1 text-xs text-muted">{{ $deck->description }}</div>
                            </td>
                            <td>{{ $deck->language->name }}</td>
                            <td>@if ($deck->level)<x-badge color="primary">{{ $deck->level->value }}</x-badge>@endif</td>
                            <td class="whitespace-nowrap text-muted">{{ $deck->category?->name ?? '—' }}</td>
                            <td class="text-right tabular-nums">{{ $deck->cards_count }}</td>
                            <td class="text-right tabular-nums">{{ $deck->learners_count }}</td>
                            <td class="whitespace-nowrap text-muted">{{ $deck->published_at?->format('d.m.Y') }}</td>
                            <td class="text-right">
                                @if (in_array($deck->id, $studiedIds))
                                    <x-badge color="success"><x-icon name="check" class="size-3.5" />Изучаю</x-badge>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $decks->links() }}
        @endif
    </div>
</x-layouts.app>
