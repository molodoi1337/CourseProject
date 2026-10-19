@use('App\Support\Format')
<x-layouts.app title="Изучайте иностранные слова">
    <section class="card mb-6 grid gap-8 p-6 sm:p-8 lg:grid-cols-[1.4fr_1fr]">
        <div>
            <x-badge color="primary" class="mb-4">Метод интервального повторения</x-badge>
            <h2 class="mb-3 text-3xl font-semibold leading-tight">Запоминайте слова надолго, повторяя их ровно тогда, когда это нужно</h2>
            <p class="mb-6 text-muted">
                «Лексикон» сам планирует повторения по алгоритму SM-2: трудные слова вы видите чаще,
                а хорошо выученные — всё реже. Достаточно 10–15 минут в день.
                Начать можно сразу, без регистрации, а учётная запись сохранит ваш прогресс.
            </p>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('catalog.index') }}" class="btn btn-primary"><x-icon name="library" />Выбрать набор</a>
                <a href="{{ route('register') }}" class="btn btn-secondary"><x-icon name="user-plus" />Регистрация</a>
            </div>
        </div>
        <div class="grid grid-cols-3 gap-3 self-center lg:grid-cols-1">
            <div class="rounded-md bg-page p-4"><div class="text-2xl font-semibold">{{ $decksCount }}</div><div class="text-sm text-muted">готовых наборов</div></div>
            <div class="rounded-md bg-page p-4"><div class="text-2xl font-semibold">{{ $wordsCount }}</div><div class="text-sm text-muted">слов в каталоге</div></div>
            <div class="rounded-md bg-page p-4"><div class="text-2xl font-semibold">{{ $languagesCount }}</div><div class="text-sm text-muted">языков</div></div>
        </div>
    </section>

    @if ($guestDecks->isNotEmpty())
        <h2 class="mb-3 text-lg font-semibold">Продолжить обучение</h2>
        <div class="mb-6 grid gap-4 md:grid-cols-3">
            @foreach ($guestDecks as $deck)
                <div class="card flex flex-col p-5">
                    <div class="mb-2 flex gap-2">
                        <x-badge>{{ $deck->language->name }}</x-badge>
                        @if ($deck->level)<x-badge color="primary">{{ $deck->level->value }}</x-badge>@endif
                    </div>
                    <div class="mb-1 font-semibold">{{ $deck->title }}</div>
                    <div class="mb-4 text-sm text-muted">
                        Начато {{ $deck->started }} из {{ $deck->cards_count }} · пора повторить {{ $deck->due }}
                    </div>
                    <a href="{{ route('catalog.study', $deck) }}" class="btn btn-primary mt-auto self-start"><x-icon name="play" />Продолжить</a>
                </div>
            @endforeach
        </div>
    @endif

    <h2 class="mb-3 text-lg font-semibold">Как это работает</h2>
    <div class="mb-6 grid gap-4 md:grid-cols-3">
        @foreach ([
            ['library', 'Выберите набор', 'Возьмите готовый набор из каталога и начните учить сразу — регистрация для этого не нужна.'],
            ['play', 'Тренируйтесь каждый день', 'Вспомните перевод, откройте ответ и оцените себя: «Снова», «Трудно», «Хорошо» или «Легко».'],
            ['chart-column', 'Сохраните прогресс', 'Зарегистрируйтесь — и слова, которые вы уже учите, перейдут в учётную запись, а графики покажут, как идёт обучение.'],
        ] as [$icon, $heading, $text])
            <div class="card p-5">
                <div class="mb-3 flex size-10 items-center justify-center rounded-md bg-primary-soft text-primary"><x-icon :name="$icon" class="size-5" /></div>
                <h3 class="mb-1 font-semibold">{{ $heading }}</h3>
                <p class="text-sm text-muted">{{ $text }}</p>
            </div>
        @endforeach
    </div>

    <h2 class="mb-3 text-lg font-semibold">Популярные наборы</h2>
    <div class="grid gap-4 md:grid-cols-3">
        @foreach ($popular as $deck)
            <a href="{{ route('catalog.show', $deck) }}" class="card block p-5 text-ink no-underline hover:border-primary hover:no-underline">
                <div class="mb-2 flex gap-2">
                    <x-badge>{{ $deck->language->name }}</x-badge>
                    @if ($deck->level)<x-badge color="primary">{{ $deck->level->value }}</x-badge>@endif
                </div>
                <div class="mb-1 font-semibold">{{ $deck->title }}</div>
                <div class="text-sm text-muted">{{ $deck->cards_count }} {{ Format::plural($deck->cards_count, 'слово', 'слова', 'слов') }} · {{ Format::plural($deck->learners_count, 'изучает', 'изучают', 'изучают') }} {{ $deck->learners_count }}</div>
            </a>
        @endforeach
    </div>
</x-layouts.app>
