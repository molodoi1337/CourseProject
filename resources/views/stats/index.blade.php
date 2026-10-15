@php
    $reviewsChart = ['type' => 'bar', 'stacked' => true, 'data' => [
        'labels' => $charts['reviews']['labels'],
        'datasets' => [
            ['label' => 'Правильно', 'data' => $charts['reviews']['correct'], 'color' => 'success'],
            ['label' => 'Ошибки', 'data' => $charts['reviews']['wrong'], 'color' => 'danger'],
        ],
    ]];
    $statusChart = ['type' => 'doughnut', 'data' => [
        'labels' => $charts['statuses']['labels'],
        'datasets' => [['data' => $charts['statuses']['values'], 'color' => ['neutral', 'warning', 'success']]],
    ]];
    $forecastChart = ['type' => 'bar', 'data' => [
        'labels' => $charts['forecast']['labels'],
        'datasets' => [['label' => 'Карточек к повторению', 'data' => $charts['forecast']['values'], 'color' => 'primary']],
    ]];
    $accuracyChart = ['type' => 'line', 'data' => [
        'labels' => $charts['accuracy']['labels'],
        'datasets' => [['label' => 'Правильных ответов, %', 'data' => $charts['accuracy']['values'], 'color' => 'primary', 'spanGaps' => true, 'tension' => 0.3, 'cubicInterpolationMode' => 'monotone']],
    ], 'options' => ['scales' => ['y' => ['min' => 0, 'max' => 100]]]];
@endphp
<x-layouts.app title="Статистика">
    <x-slot:actions>
        <div class="inline-flex overflow-hidden rounded-md border border-line bg-surface text-sm">
            @foreach ([7 => '7 дней', 30 => '30 дней', 90 => '90 дней'] as $value => $label)
                <a href="{{ route('stats', ['days' => $value]) }}"
                   class="px-3 py-2 no-underline hover:no-underline {{ $days === $value ? 'bg-primary text-white' : 'text-ink hover:bg-page' }}">{{ $label }}</a>
            @endforeach
        </div>
    </x-slot:actions>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Повторений за период" :value="$summary['reviews']" icon="rotate-ccw" />
        <x-stat label="Правильных ответов" :value="$summary['accuracy'].'%'" icon="target" color="success" />
        <x-stat label="Дней с тренировками" :value="$summary['days_active']" icon="calendar-clock" color="warning" />
        <x-stat label="Дней подряд" :value="$streak" icon="flame" color="danger" />
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <div class="card p-4 lg:col-span-2">
            <h2 class="mb-3 font-semibold">Повторения по дням</h2>
            <div class="h-64"><canvas data-chart="{{ json_encode($reviewsChart) }}" aria-label="Повторения по дням"></canvas></div>
        </div>
        <div class="card p-4">
            <h2 class="mb-3 font-semibold">Слова по статусам</h2>
            <div class="h-64"><canvas data-chart="{{ json_encode($statusChart) }}" aria-label="Слова по статусам"></canvas></div>
        </div>
        <div class="card p-4 lg:col-span-2">
            <h2 class="mb-3 font-semibold">Доля правильных ответов</h2>
            <div class="h-56"><canvas data-chart="{{ json_encode($accuracyChart) }}" aria-label="Доля правильных ответов"></canvas></div>
        </div>
        <div class="card p-4">
            <h2 class="mb-3 font-semibold">Прогноз на 14 дней</h2>
            <div class="h-56"><canvas data-chart="{{ json_encode($forecastChart) }}" aria-label="Прогноз повторений"></canvas></div>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card overflow-x-auto lg:col-span-2">
            <div class="border-b border-line px-4 py-3 font-semibold">Трудные слова</div>
            @if ($hardest->isEmpty())
                <x-empty icon="graduation-cap" text="Трудных слов пока нет." />
            @else
                <table class="table">
                    <thead><tr><th>Слово</th><th>Перевод</th><th>Набор</th><th class="text-right">Забыто раз</th><th class="text-right">Лёгкость (EF)</th></tr></thead>
                    <tbody>
                        @foreach ($hardest as $p)
                            <tr>
                                <td class="font-medium">{{ $p->card->word }}</td>
                                <td>{{ $p->card->translation }}</td>
                                <td class="text-muted">{{ $p->card->deck->title }}</td>
                                <td class="text-right tabular-nums">{{ $p->lapses }}</td>
                                <td class="text-right tabular-nums">{{ number_format($p->ease_factor, 2, ',', '') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <form method="GET" action="{{ route('stats.report', 'pdf') }}" class="card p-4">
            <h2 class="mb-1 font-semibold">Отчёт о прогрессе</h2>
            <p class="mb-4 text-sm text-muted">Сводка, повторения по дням и трудные слова за выбранный период.</p>
            <div class="mb-4 grid grid-cols-2 gap-3">
                <div>
                    <label class="label" for="from">С</label>
                    <input id="from" name="from" type="date" value="{{ today()->subDays(29)->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" class="input" required>
                </div>
                <div>
                    <label class="label" for="to">По</label>
                    <input id="to" name="to" type="date" value="{{ today()->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" class="input" required>
                </div>
            </div>
            @if ($errors->any())<p class="error mb-3">{{ $errors->first() }}</p>@endif
            <div class="flex flex-wrap gap-2">
                <button class="btn btn-primary"><x-icon name="file-down" />Скачать PDF</button>
                <button class="btn btn-secondary" formaction="{{ route('stats.report', 'xlsx') }}"><x-icon name="file-spreadsheet" />Скачать XLSX</button>
            </div>
        </form>
    </div>
</x-layouts.app>
