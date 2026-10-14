<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Отчёт о прогрессе</title>
    @include('reports.style')
</head>
<body>
    <div class="header">
        <span class="brand">Лексикон</span>
        <h1>Отчёт о прогрессе изучения слов</h1>
        <div class="muted">
            Ученик: {{ $user->name }} ({{ $user->email }}) ·
            период: {{ $from->format('d.m.Y') }} — {{ $to->format('d.m.Y') }} ·
            сформирован {{ $generatedAt->format('d.m.Y H:i') }}
        </div>
    </div>

    <table class="tiles">
        <tr>
            <td><div class="muted">Повторений</div><div class="tile-value">{{ $summary['reviews'] }}</div></td>
            <td><div class="muted">Правильных ответов</div><div class="tile-value">{{ $summary['accuracy'] }}%</div></td>
            <td><div class="muted">Дней с тренировками</div><div class="tile-value">{{ $summary['days_active'] }}</div></td>
            <td><div class="muted">Выучено слов</div><div class="tile-value">{{ $statuses['learned'] }}</div></td>
        </tr>
    </table>

    <h2>Слова по статусам изучения</h2>
    <table>
        <tr><th>Новые</th><th>Изучаются</th><th>Выучены</th><th>Всего</th></tr>
        <tr>
            <td class="num">{{ $statuses['new'] }}</td>
            <td class="num">{{ $statuses['learning'] }}</td>
            <td class="num">{{ $statuses['learned'] }}</td>
            <td class="num">{{ array_sum($statuses) }}</td>
        </tr>
    </table>

    <h2>Повторения по дням</h2>
    @php($max = max(1, $byDay->max('total')))
    <table>
        <tr><th style="width: 70px">Дата</th><th class="num" style="width: 70px">Повторений</th><th class="num" style="width: 70px">Правильно</th><th></th></tr>
        @foreach ($byDay as $day => $d)
            <tr>
                <td>{{ \Illuminate\Support\Carbon::parse($day)->format('d.m.Y') }}</td>
                <td class="num">{{ $d['total'] }}</td>
                <td class="num">{{ $d['correct'] }}</td>
                <td>@if ($d['total'])<div class="bar" style="width: {{ round($d['total'] * 100 / $max) }}%"></div>@endif</td>
            </tr>
        @endforeach
    </table>

    <h2>Трудные слова</h2>
    @if ($hardest->isEmpty())
        <p class="muted">Трудных слов нет.</p>
    @else
        <table>
            <tr><th>Слово</th><th>Перевод</th><th>Набор</th><th class="num">Забыто раз</th><th class="num">Коэффициент лёгкости</th></tr>
            @foreach ($hardest as $p)
                <tr>
                    <td>{{ $p->card->word }}</td>
                    <td>{{ $p->card->translation }}</td>
                    <td>{{ $p->card->deck->title }}</td>
                    <td class="num">{{ $p->lapses }}</td>
                    <td class="num">{{ number_format($p->ease_factor, 2, ',', '') }}</td>
                </tr>
            @endforeach
        </table>
    @endif
</body>
</html>
