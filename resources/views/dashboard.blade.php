@use('App\Support\Format')
<x-layouts.app title="Главная">
    <x-slot:actions>
        <a href="{{ route('study') }}" class="btn btn-primary"><x-icon name="play" />Начать тренировку</a>
    </x-slot:actions>

    <p class="-mt-4 mb-6 text-muted">Здравствуйте, {{ $user->name }}!
        @if ($due + $new > 0)
            Сегодня вас ждут {{ $due }} {{ Format::plural($due, 'слово', 'слова', 'слов') }} на повторение и {{ $new }} {{ Format::plural($new, 'новое слово', 'новых слова', 'новых слов') }}.
        @else
            На сегодня всё повторено — отличная работа!
        @endif
    </p>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="К повторению" :value="$due" icon="clock" color="warning" />
        <x-stat label="Новых на сегодня" :value="$new" icon="plus" />
        <x-stat label="Выучено слов" :value="$statuses['learned']" icon="graduation-cap" color="success" :hint="'изучается: '.$statuses['learning']" />
        <x-stat label="Дней подряд" :value="$streak" icon="flame" color="danger" :hint="'сегодня ответов: '.$today['reviews']" />
    </div>

    <div class="card">
        <div class="flex items-center justify-between border-b border-line px-4 py-3">
            <h2 class="font-semibold">Мои наборы</h2>
            <a href="{{ route('decks.index') }}" class="text-sm">Все наборы</a>
        </div>
        @forelse ($decks as $deck)
            <div class="flex flex-wrap items-center gap-4 border-b border-line px-4 py-3 last:border-b-0">
                <div class="min-w-0 flex-1">
                    <a href="{{ route('decks.show', $deck) }}" class="font-medium">{{ $deck->title }}</a>
                    <div class="text-sm text-muted">{{ $deck->language->name }} · {{ $deck->cards_count }} {{ Format::plural($deck->cards_count, 'слово', 'слова', 'слов') }}</div>
                </div>
                @if ($deck->due_count > 0)
                    <x-badge color="warning">К повторению: {{ $deck->due_count }}</x-badge>
                @else
                    <x-badge color="success">Повторено</x-badge>
                @endif
                <a href="{{ route('study', $deck) }}" class="btn btn-secondary btn-sm"><x-icon name="play" />Тренировать</a>
            </div>
        @empty
            <x-empty icon="book-open" text="Вы пока не изучаете ни одного набора. Добавьте готовый набор из каталога или создайте свой.">
                <div class="flex gap-2">
                    <a href="{{ route('catalog.index') }}" class="btn btn-primary"><x-icon name="library" />Каталог</a>
                    <a href="{{ route('decks.create') }}" class="btn btn-secondary"><x-icon name="plus" />Создать набор</a>
                </div>
            </x-empty>
        @endforelse
    </div>
</x-layouts.app>
