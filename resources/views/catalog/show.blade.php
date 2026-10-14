<x-layouts.app :title="$deck->title" :breadcrumbs="['Каталог наборов' => route('catalog.index')]">
    <x-slot:actions>
        <a href="{{ route('catalog.demo', $deck) }}" class="btn btn-secondary"><x-icon name="eye" />Попробовать</a>
        @auth
            @if ($isStudying)
                <a href="{{ route('study', $deck) }}" class="btn btn-primary"><x-icon name="play" />Тренировать</a>
            @else
                <form method="POST" action="{{ route('decks.study.add', $deck) }}">
                    @csrf
                    <button class="btn btn-primary"><x-icon name="plus" />Добавить в мои наборы</button>
                </form>
            @endif
        @else
            <a href="{{ route('register') }}" class="btn btn-primary"><x-icon name="user-plus" />Зарегистрироваться и учить</a>
        @endauth
    </x-slot:actions>

    <div class="card mb-4 flex flex-wrap gap-x-8 gap-y-3 p-4 text-sm">
        <div><div class="text-muted">Язык</div><div class="font-medium">{{ $deck->language->name }}</div></div>
        <div><div class="text-muted">Уровень</div><div class="font-medium">{{ $deck->level?->label() ?? '—' }}</div></div>
        <div><div class="text-muted">Категория</div><div class="font-medium">{{ $deck->category?->name ?? '—' }}</div></div>
        <div><div class="text-muted">Слов</div><div class="font-medium">{{ $deck->cards_count }}</div></div>
        <div><div class="text-muted">Изучают</div><div class="font-medium">{{ $deck->learners_count }}</div></div>
        <div><div class="text-muted">Автор</div><div class="font-medium">{{ $deck->owner->name }}</div></div>
        @if ($deck->description)
            <p class="w-full text-muted">{{ $deck->description }}</p>
        @endif
    </div>

    <x-filter-bar :reset="route('catalog.show', $deck)">
        <x-search-input placeholder="Слово или перевод" />
        <div class="w-52">
            <label class="label" for="pos">Часть речи</label>
            <select id="pos" name="pos" class="input">
                <option value="">Все</option>
                @foreach ($partsOfSpeech as $pos)
                    <option value="{{ $pos->value }}" @selected(request('pos') === $pos->value)>{{ $pos->label() }}</option>
                @endforeach
            </select>
        </div>
    </x-filter-bar>

    <div class="card overflow-x-auto">
        @if ($cards->isEmpty())
            <x-empty icon="search" text="Слова не найдены." />
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th><x-sort-link column="word" label="Слово" :default="true" /></th>
                        <th>Транскрипция</th>
                        <th>Перевод</th>
                        <th>Часть речи</th>
                        <th>Пример</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($cards as $card)
                        <tr>
                            <td class="font-medium">{{ $card->word }}</td>
                            <td class="text-muted">{{ $card->transcription ? "[{$card->transcription}]" : '' }}</td>
                            <td>{{ $card->translation }}</td>
                            <td class="text-muted">{{ $card->part_of_speech?->label() }}</td>
                            <td class="text-muted">{{ $card->example }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $cards->links() }}
        @endif
    </div>
</x-layouts.app>
