<x-layouts.app title="Мои наборы">
    <x-slot:actions>
        <a href="{{ route('catalog.index') }}" class="btn btn-secondary"><x-icon name="library" />Каталог</a>
        <a href="{{ route('decks.create') }}" class="btn btn-primary"><x-icon name="plus" />Создать набор</a>
    </x-slot:actions>

    <x-filter-bar :reset="route('decks.index')">
        <x-search-input placeholder="Название набора" />
        <div class="w-44">
            <label class="label" for="language">Язык</label>
            <select id="language" name="language" class="input">
                <option value="">Все языки</option>
                @foreach ($languages as $language)
                    <option value="{{ $language->id }}" @selected(request('language') == $language->id)>{{ $language->name }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex h-9 items-center gap-2 text-sm">
            <input type="checkbox" name="has_due" value="1" class="checkbox" @checked(request()->boolean('has_due'))>
            Есть слова к повторению
        </label>
    </x-filter-bar>

    <div class="card overflow-x-auto">
        @if ($decks->isEmpty())
            <x-empty icon="book-open" text="Наборов не найдено. Создайте свой набор или добавьте готовый из каталога.">
                <a href="{{ route('decks.create') }}" class="btn btn-primary"><x-icon name="plus" />Создать набор</a>
            </x-empty>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th><x-sort-link column="title" label="Название" :default="true" /></th>
                        <th>Язык</th>
                        <th>Доступ</th>
                        <th class="text-right"><x-sort-link column="cards_count" label="Слов" /></th>
                        <th class="text-right"><x-sort-link column="due_count" label="К повторению" /></th>
                        <th><x-sort-link column="last_studied_at" label="Последняя тренировка" /></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($decks as $deck)
                        <tr>
                            <td class="min-w-56">
                                <a href="{{ route('decks.show', $deck) }}" class="font-medium">{{ $deck->title }}</a>
                                @if ($deck->user_id !== auth()->id())
                                    <div class="text-xs text-muted">из каталога</div>
                                @endif
                            </td>
                            <td>{{ $deck->language->name }}</td>
                            <td>
                                @if ($deck->is_public)
                                    <x-badge color="primary"><x-icon name="globe" class="size-3.5" />Публичный</x-badge>
                                @else
                                    <x-badge>Личный</x-badge>
                                @endif
                            </td>
                            <td class="text-right tabular-nums">{{ $deck->cards_count }}</td>
                            <td class="text-right">
                                @if ($deck->due_count)
                                    <x-badge color="warning">{{ $deck->due_count }}</x-badge>
                                @else
                                    <span class="text-muted">0</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-muted">{{ $deck->last_studied_at ? \Illuminate\Support\Carbon::parse($deck->last_studied_at)->format('d.m.Y H:i') : '—' }}</td>
                            <td class="text-right">
                                <a href="{{ route('study', $deck) }}" class="btn btn-secondary btn-sm"><x-icon name="play" />Тренировать</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $decks->links() }}
        @endif
    </div>
</x-layouts.app>
