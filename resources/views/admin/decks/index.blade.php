<x-layouts.app title="Публичные наборы" :breadcrumbs="['Администрирование' => route('admin.dashboard')]">
    <x-filter-bar :reset="route('admin.decks.index')">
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
    </x-filter-bar>

    <div class="card overflow-x-auto">
        @if ($decks->isEmpty())
            <x-empty icon="globe" text="Публичных наборов не найдено." />
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th><x-sort-link column="title" label="Название" /></th>
                        <th>Автор</th>
                        <th>Язык</th>
                        <th class="text-right"><x-sort-link column="cards_count" label="Слов" /></th>
                        <th class="text-right"><x-sort-link column="learners_count" label="Изучают" /></th>
                        <th><x-sort-link column="published_at" label="Опубликован" :default="true" default-dir="desc" /></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($decks as $deck)
                        <tr>
                            <td class="min-w-56"><a href="{{ route('catalog.show', $deck) }}" class="font-medium">{{ $deck->title }}</a></td>
                            <td class="text-muted">{{ $deck->owner->name }}</td>
                            <td>{{ $deck->language->name }}</td>
                            <td class="text-right tabular-nums">{{ $deck->cards_count }}</td>
                            <td class="text-right tabular-nums">{{ $deck->learners_count }}</td>
                            <td class="whitespace-nowrap text-muted">{{ $deck->published_at?->format('d.m.Y') }}</td>
                            <td class="whitespace-nowrap text-right">
                                <form method="POST" action="{{ route('admin.decks.unpublish', $deck) }}" class="inline" onsubmit="return confirm('Снять набор с публикации? Он останется у автора как личный.')">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-secondary btn-sm"><x-icon name="eye" />Снять с публикации</button>
                                </form>
                                <x-delete-button :action="route('admin.decks.destroy', $deck)" :confirm="'Удалить набор «'.$deck->title.'» у всех пользователей?'" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $decks->links() }}
        @endif
    </div>
</x-layouts.app>
