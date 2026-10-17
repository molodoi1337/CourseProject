<x-layouts.app :title="$deck->title" :breadcrumbs="['Мои наборы' => route('decks.index')]">
    <x-slot:actions>
        @if ($isStudying)
            <a href="{{ route('study', $deck) }}" class="btn btn-primary"><x-icon name="play" />Тренировать ({{ $due + $new }})</a>
        @else
            <form method="POST" action="{{ route('decks.study.add', $deck) }}">
                @csrf
                <button class="btn btn-primary"><x-icon name="plus" />Добавить в мои наборы</button>
            </form>
        @endif
        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button class="btn btn-secondary" @click="open = !open"><x-icon name="download" />Экспорт<x-icon name="chevron-down" /></button>
            {{-- Меню закрывается после выбора формата: скачивание файла не перезагружает страницу --}}
            <div x-show="open" x-cloak @click="open = false" class="card absolute right-0 z-10 mt-1 w-44 p-1 shadow-lg">
                <a class="nav-link" href="{{ route('decks.export', [$deck, 'xlsx']) }}"><x-icon name="file-spreadsheet" />Excel (XLSX)</a>
                <a class="nav-link" href="{{ route('decks.export', [$deck, 'csv']) }}"><x-icon name="file-text" />CSV</a>
                <a class="nav-link" href="{{ route('decks.export', [$deck, 'json']) }}"><x-icon name="file-down" />JSON</a>
            </div>
        </div>
        @if ($isOwner)
            <a href="{{ route('decks.import', $deck) }}" class="btn btn-secondary"><x-icon name="upload" />Импорт</a>
            <a href="{{ route('decks.edit', $deck) }}" class="btn btn-secondary"><x-icon name="pencil" />Изменить</a>
        @elseif ($isStudying)
            <form method="POST" action="{{ route('decks.study.remove', $deck) }}" onsubmit="return confirm('Убрать набор из «Моих наборов»? Прогресс сохранится.')">
                @csrf @method('DELETE')
                <button class="btn btn-secondary"><x-icon name="x" />Убрать из моих</button>
            </form>
        @endif
    </x-slot:actions>

    <div class="mb-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Всего слов" :value="$deck->cards_count" icon="book-open" />
        <x-stat label="К повторению" :value="$due" icon="clock" color="warning" />
        <x-stat label="Новых на сегодня" :value="$new" icon="plus" />
        <div class="card p-4 text-sm">
            <div class="text-muted">{{ $deck->language->name }} · {{ $deck->level?->value ?? 'уровень не указан' }}</div>
            <div class="text-muted">{{ $deck->category?->name ?? 'без категории' }}</div>
            <div class="mt-1">
                @if ($deck->is_public)
                    <x-badge color="primary"><x-icon name="globe" class="size-3.5" />Опубликован в каталоге</x-badge>
                @else
                    <x-badge>Личный набор</x-badge>
                @endif
            </div>
            @unless ($isOwner)<div class="mt-1 text-muted">Автор: {{ $deck->owner->name }}</div>@endunless
        </div>
    </div>

    <x-filter-bar :reset="route('decks.show', $deck)">
        <x-search-input placeholder="Слово или перевод" />
        <fieldset>
            <legend class="label">Статус</legend>
            <div class="flex h-9 items-center gap-3 text-sm">
                <label class="flex items-center gap-1"><input type="radio" name="status" value="" class="accent-primary" @checked(! request('status'))>Все</label>
                @foreach ($statuses as $status)
                    <label class="flex items-center gap-1"><input type="radio" name="status" value="{{ $status->value }}" class="accent-primary" @checked(request('status') === $status->value)>{{ $status->label() }}</label>
                @endforeach
            </div>
        </fieldset>
        <label class="flex h-9 items-center gap-2 text-sm">
            <input type="checkbox" name="due" value="1" class="checkbox" @checked(request()->boolean('due'))>Только к повторению
        </label>
        <div class="w-44">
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
        <div class="flex items-center justify-between border-b border-line px-4 py-3">
            <h2 class="font-semibold">Слова</h2>
            @if ($isOwner)
                <a href="{{ route('decks.cards.create', $deck) }}" class="btn btn-primary btn-sm"><x-icon name="plus" />Добавить слово</a>
            @endif
        </div>
        @if ($cards->isEmpty())
            <x-empty icon="book-open" text="Слов не найдено.">
                @if ($isOwner && $deck->cards_count === 0)
                    <div class="flex gap-2">
                        <a href="{{ route('decks.cards.create', $deck) }}" class="btn btn-primary"><x-icon name="plus" />Добавить слово</a>
                        <a href="{{ route('decks.import', $deck) }}" class="btn btn-secondary"><x-icon name="upload" />Импорт из файла</a>
                    </div>
                @endif
            </x-empty>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th><x-sort-link column="word" label="Слово" /></th>
                        <th>Перевод</th>
                        <th>Часть речи</th>
                        <th>Статус</th>
                        <th><x-sort-link column="due_at" label="Следующее повторение" /></th>
                        <th><x-sort-link column="created_at" label="Добавлено" :default="true" /></th>
                        @if ($isOwner)<th></th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($cards as $card)
                        @php($status = \App\Enums\CardStatus::fromInterval($card->interval_days === null ? null : (int) $card->interval_days))
                        <tr>
                            <td>
                                <div class="font-medium">{{ $card->word }}</div>
                                @if ($card->transcription)<div class="text-xs text-muted">[{{ $card->transcription }}]</div>@endif
                            </td>
                            <td>{{ $card->translation }}</td>
                            <td class="text-muted">{{ $card->part_of_speech?->label() }}</td>
                            <td><x-status-badge :status="$status" /></td>
                            <td class="whitespace-nowrap">
                                @if ($card->due_at)
                                    @php($dueAt = \Illuminate\Support\Carbon::parse($card->due_at))
                                    <span class="{{ $dueAt->isPast() ? 'font-medium text-warning-ink' : 'text-muted' }}">
                                        {{ $dueAt->isPast() ? 'сейчас' : $dueAt->format('d.m.Y') }}
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-muted">{{ $card->created_at->format('d.m.Y') }}</td>
                            @if ($isOwner)
                                <td class="whitespace-nowrap text-right">
                                    <a href="{{ route('cards.edit', $card) }}" class="btn btn-ghost btn-icon" title="Изменить"><x-icon name="pencil" /></a>
                                    <x-delete-button :action="route('cards.destroy', $card)" :confirm="'Удалить слово «'.$card->word.'»?'" />
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $cards->links() }}
        @endif
    </div>
</x-layouts.app>
