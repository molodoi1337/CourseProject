@php
    $activityChart = ['type' => 'bar', 'data' => [
        'labels' => $charts['labels'],
        'datasets' => [['label' => 'Повторений', 'data' => $charts['reviews'], 'color' => 'primary']],
    ]];
    $registrationsChart = ['type' => 'line', 'data' => [
        'labels' => $charts['labels'],
        'datasets' => [['label' => 'Регистраций', 'data' => $charts['registrations'], 'color' => 'success', 'tension' => 0.3, 'cubicInterpolationMode' => 'monotone']],
    ]];
@endphp
<x-layouts.app title="Панель администратора">
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Пользователей" :value="$counts['users']" icon="users" :hint="'учеников: '.$counts['learners'].', заблокировано: '.$counts['blocked']" />
        <x-stat label="Активны за 30 дней" :value="$counts['active']" icon="flame" color="danger" />
        <x-stat label="Наборов слов" :value="$counts['decks']" icon="book-open" color="success" :hint="'публичных: '.$counts['public'].', слов: '.$counts['cards']" />
        <x-stat label="Повторений за 30 дней" :value="$counts['reviews']" icon="rotate-ccw" color="warning" />
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-2">
        <div class="card p-4">
            <h2 class="mb-3 font-semibold">Активность учеников (повторения по дням)</h2>
            <div class="h-60"><canvas data-chart="{{ json_encode($activityChart) }}"></canvas></div>
        </div>
        <div class="card p-4">
            <h2 class="mb-3 font-semibold">Регистрации по дням</h2>
            <div class="h-60"><canvas data-chart="{{ json_encode($registrationsChart) }}"></canvas></div>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card overflow-x-auto lg:col-span-2">
            <div class="flex items-center justify-between border-b border-line px-4 py-3">
                <h2 class="font-semibold">Новые пользователи</h2>
                <a href="{{ route('admin.users.index') }}" class="text-sm">Все пользователи</a>
            </div>
            <table class="table">
                <thead><tr><th>Имя</th><th>Электронная почта</th><th>Роль</th><th>Регистрация</th></tr></thead>
                <tbody>
                    @foreach ($latestUsers as $u)
                        <tr>
                            <td class="font-medium">{{ $u->name }}</td>
                            <td class="text-muted">{{ $u->email }}</td>
                            <td><x-badge :color="$u->isAdmin() ? 'primary' : 'neutral'">{{ $u->role->name }}</x-badge></td>
                            <td class="text-muted">{{ $u->created_at->format('d.m.Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <form method="GET" action="{{ route('admin.reports.users', 'pdf') }}" class="card p-4">
            <h2 class="mb-1 font-semibold">Сводный отчёт по пользователям</h2>
            <p class="mb-4 text-sm text-muted">Наборы, выученные слова и повторения каждого пользователя за период.</p>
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
                <button class="btn btn-primary"><x-icon name="file-down" />PDF</button>
                <button class="btn btn-secondary" formaction="{{ route('admin.reports.users', 'xlsx') }}"><x-icon name="file-spreadsheet" />XLSX</button>
            </div>
        </form>
    </div>
</x-layouts.app>
