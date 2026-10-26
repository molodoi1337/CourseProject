@use('App\Support\Format')
@php
    $title = 'Тренировка';
    $breadcrumbs = $guest
        ? ['Каталог наборов' => route('catalog.index'), $deck->title => route('catalog.show', $deck)]
        : ($deck ? ['Мои наборы' => route('decks.index'), $deck->title => route('decks.show', $deck)] : []);
    // Кнопки оценки: значение, подпись, цвет полосы сверху, клавиша
    $ratings = [
        1 => ['Снова', 'border-t-danger'],
        2 => ['Трудно', 'border-t-warning'],
        3 => ['Хорошо', 'border-t-primary'],
        4 => ['Легко', 'border-t-success'],
    ];
@endphp
<x-layouts.app :title="$title" :breadcrumbs="$breadcrumbs">
    @if ($cards->isEmpty())
        @php($moreUrl = $guest ? route('catalog.study', ['deck' => $deck, 'extra' => \App\Services\StudyQueueService::EXTRA_NEW]) : route('study', ['deck' => $deck, 'extra' => \App\Services\StudyQueueService::EXTRA_NEW]))
        <div class="card mx-auto max-w-2xl">
            @if ($waitingNew > 0)
                {{-- Новые слова в наборе есть, но дневной лимит уже исчерпан --}}
                <x-empty icon="calendar-clock" text="Повторять сейчас нечего, а новые слова на сегодня закончились: сегодня вы начали учить {{ $startedToday }} {{ Format::plural($startedToday, 'слово', 'слова', 'слов') }} при дневном лимите {{ $dailyLimit }}. Лимит общий для всех наборов: так слова успевают закрепиться, а повторений через несколько дней не становится слишком много. {{ $deck ? 'В этом наборе' : 'В ваших наборах' }} ждут ещё {{ $waitingNew }} {{ Format::plural($waitingNew, 'новое слово', 'новых слова', 'новых слов') }}.">
                    <div class="flex flex-wrap justify-center gap-2">
                        <a href="{{ $moreUrl }}" class="btn btn-primary"><x-icon name="plus" />Учить ещё {{ \App\Services\StudyQueueService::EXTRA_NEW }} слов</a>
                        @if ($guest)
                            <a href="{{ route('register') }}" class="btn btn-secondary"><x-icon name="user-plus" />Сохранить прогресс</a>
                        @else
                            <a href="{{ route('profile.edit') }}" class="btn btn-secondary"><x-icon name="user" />Изменить лимит</a>
                        @endif
                    </div>
                </x-empty>
            @else
                <x-empty icon="circle-check" text="{{ $deck ? 'Все слова этого набора начаты, и повторять сейчас нечего' : 'Повторять сейчас нечего, и новых слов в ваших наборах не осталось' }} — следующие повторения появятся по расписанию. Возвращайтесь позже или добавьте новый набор из каталога.">
                    <div class="flex gap-2">
                        @if ($guest)
                            <a href="{{ route('register') }}" class="btn btn-primary"><x-icon name="user-plus" />Сохранить прогресс</a>
                            <a href="{{ route('catalog.index') }}" class="btn btn-secondary"><x-icon name="library" />Каталог</a>
                        @else
                            <a href="{{ route('dashboard') }}" class="btn btn-primary"><x-icon name="layout-dashboard" />На главную</a>
                            <a href="{{ route('catalog.index') }}" class="btn btn-secondary"><x-icon name="library" />Каталог</a>
                        @endif
                    </div>
                </x-empty>
            @endif
        </div>
    @else
        <div class="mx-auto max-w-2xl" x-data="study(@js(['cards' => $cards, 'csrf' => csrf_token()]))">

            {{-- Ход тренировки --}}
            <div x-show="!done">
                <div class="mb-2 flex items-center justify-between text-sm text-muted">
                    <span>Осталось карточек: <b class="text-ink" x-text="remaining"></b></span>
                    <span x-text="progress + '%'"></span>
                </div>
                <div class="mb-4 h-1.5 overflow-hidden rounded-full bg-line">
                    <div class="h-full bg-primary transition-all" :style="`width: ${progress}%`"></div>
                </div>

                <div class="card flex min-h-80 flex-col items-center justify-center p-8 text-center">
                    <div class="mb-3 flex items-center gap-2">
                        <x-badge color="primary" x-show="current?.is_new">Новое слово</x-badge>
                        <span class="text-xs text-muted" x-text="current?.deck"></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="text-4xl font-semibold break-all" x-text="current?.word"></div>
                        <button type="button" class="btn btn-ghost btn-icon" @click="speak()" title="Произношение"><x-icon name="volume-2" class="size-5" /></button>
                    </div>
                    <div class="mt-1 text-muted" x-show="current?.transcription" x-text="`[${current?.transcription}]`"></div>

                    <div x-show="revealed" x-cloak class="mt-6 w-full border-t border-line pt-6">
                        <div class="text-2xl font-medium" x-text="current?.translation"></div>
                        <div class="mt-1 text-sm text-muted" x-show="current?.pos" x-text="current?.pos"></div>
                        <div class="mx-auto mt-4 max-w-md rounded-md bg-page p-3 text-sm" x-show="current?.example">
                            <div class="italic" x-text="current?.example"></div>
                            <div class="text-muted" x-text="current?.example_translation"></div>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="button" x-show="!revealed" class="btn btn-primary h-12 w-full text-base" @click="reveal()">
                        Показать ответ <kbd class="ml-2 rounded border border-white/30 px-1.5 text-xs">Пробел</kbd>
                    </button>
                    <div x-show="revealed" x-cloak class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach ($ratings as $value => [$label, $accent])
                            <button type="button" class="btn btn-secondary h-auto flex-col gap-0 border-t-4 py-2 {{ $accent }}" @click="rate({{ $value }})" :disabled="busy">
                                <span class="text-sm font-medium">{{ $label }}</span>
                                <span class="text-xs text-muted" x-show="current?.intervals" x-text="current?.intervals?.[{{ $value }}]"></span>
                                <span class="text-[11px] text-muted/70">клавиша {{ $value }}</span>
                            </button>
                        @endforeach
                    </div>
                    <p class="error mt-2 text-center" x-show="error" x-text="error"></p>
                </div>
                <p class="mt-4 flex items-center justify-center gap-2 text-xs text-muted">
                    <x-icon name="keyboard" class="size-3.5" />Пробел — показать ответ, 1–4 — оценка. Под кнопкой — через сколько слово появится снова.
                </p>
            </div>

            {{-- Итоги --}}
            <div x-show="done" x-cloak class="card p-8 text-center">
                <div class="mx-auto mb-4 flex size-14 items-center justify-center rounded-full bg-success-soft text-success-ink"><x-icon name="circle-check" class="size-7" /></div>
                <h2 class="mb-6 text-xl font-semibold">Тренировка завершена</h2>
                <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-md bg-page p-3"><div class="text-2xl font-semibold" x-text="stats.reviewed"></div><div class="text-xs text-muted">повторено</div></div>
                    <div class="rounded-md bg-page p-3"><div class="text-2xl font-semibold" x-text="stats.learned"></div><div class="text-xs text-muted">новых слов</div></div>
                    <div class="rounded-md bg-page p-3"><div class="text-2xl font-semibold" x-text="accuracy + '%'"></div><div class="text-xs text-muted">правильных ответов</div></div>
                    <div class="rounded-md bg-page p-3"><div class="text-lg font-semibold leading-8" x-text="elapsed"></div><div class="text-xs text-muted">время</div></div>
                </div>
                @if ($guest)
                    <p class="mx-auto mb-6 max-w-md text-sm text-muted">
                        Вы занимаетесь без регистрации: прогресс хранится только в этом браузере и пропадёт
                        через {{ Format::minutes(config('session.lifetime')) }} без занятий. Зарегистрируйтесь — и он сохранится в учётной записи.
                    </p>
                @endif
                <div class="flex flex-wrap justify-center gap-2">
                    @if ($guest)
                        <a href="{{ route('register') }}" class="btn btn-primary"><x-icon name="user-plus" />Сохранить прогресс</a>
                        <a href="{{ route('catalog.show', $deck) }}" class="btn btn-secondary">К набору</a>
                    @else
                        <a href="{{ route('dashboard') }}" class="btn btn-primary"><x-icon name="layout-dashboard" />На главную</a>
                        <a href="{{ route('stats') }}" class="btn btn-secondary"><x-icon name="chart-column" />Статистика</a>
                    @endif
                </div>
            </div>
        </div>
    @endif
</x-layouts.app>
