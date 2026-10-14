<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Сводный отчёт по пользователям</title>
    @include('reports.style')
</head>
<body>
    <div class="header">
        <span class="brand">Лексикон</span>
        <h1>Сводный отчёт по пользователям</h1>
        <div class="muted">Период: {{ $from->format('d.m.Y') }} — {{ $to->format('d.m.Y') }} · сформирован {{ $generatedAt->format('d.m.Y H:i') }}</div>
    </div>

    <table class="tiles">
        <tr>
            <td><div class="muted">Пользователей</div><div class="tile-value">{{ $rows->count() }}</div></td>
            <td><div class="muted">Заблокировано</div><div class="tile-value">{{ $rows->where('state', 'Заблокирован')->count() }}</div></td>
            <td><div class="muted">Повторений за период</div><div class="tile-value">{{ $rows->sum('reviews') }}</div></td>
            <td><div class="muted">Выучено слов (всего)</div><div class="tile-value">{{ $rows->sum('learned') }}</div></td>
        </tr>
    </table>

    <h2>Пользователи</h2>
    <table>
        <tr>
            @foreach ($headings as $heading)<th>{{ $heading }}</th>@endforeach
        </tr>
        @foreach ($rows as $r)
            <tr>
                <td>{{ $r['name'] }}</td>
                <td>{{ $r['email'] }}</td>
                <td>{{ $r['role'] }}</td>
                <td>{{ $r['state'] }}</td>
                <td>{{ $r['registered'] }}</td>
                <td class="num">{{ $r['decks'] }}</td>
                <td class="num">{{ $r['learned'] }}</td>
                <td class="num">{{ $r['reviews'] }}</td>
                <td>{{ $r['last_active'] }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>
