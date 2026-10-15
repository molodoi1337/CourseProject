<x-layouts.app title="Пользователи" :breadcrumbs="['Администрирование' => route('admin.dashboard')]">
    <x-slot:actions>
        <a href="{{ route('admin.users.export', request()->query()) }}" class="btn btn-secondary"><x-icon name="file-text" />Экспорт в CSV</a>
    </x-slot:actions>

    <x-filter-bar :reset="route('admin.users.index')">
        <x-search-input placeholder="Имя или электронная почта" />
        <div class="w-48">
            <label class="label" for="role">Роль</label>
            <select id="role" name="role" class="input">
                <option value="">Все роли</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->id }}" @selected(request('role') == $role->id)>{{ $role->name }}</option>
                @endforeach
            </select>
        </div>
        <fieldset>
            <legend class="label">Состояние</legend>
            <div class="flex h-9 items-center gap-3 text-sm">
                @foreach (['' => 'Все', 'active' => 'Активные', 'blocked' => 'Заблокированные'] as $value => $label)
                    <label class="flex items-center gap-1"><input type="radio" name="state" value="{{ $value }}" class="accent-primary" @checked(request('state', '') === $value)>{{ $label }}</label>
                @endforeach
            </div>
        </fieldset>
    </x-filter-bar>

    <div class="card overflow-x-auto">
        @if ($users->isEmpty())
            <x-empty icon="users" text="Пользователи не найдены." />
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th><x-sort-link column="name" label="Пользователь" /></th>
                        <th>Роль</th>
                        <th>Состояние</th>
                        <th class="text-right">Наборов</th>
                        <th><x-sort-link column="created_at" label="Регистрация" :default="true" default-dir="desc" /></th>
                        <th><x-sort-link column="last_active_at" label="Активность" /></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $u->name }} @if ($u->is(auth()->user()))<span class="text-xs font-normal text-muted">(вы)</span>@endif</div>
                                <div class="text-xs text-muted">{{ $u->email }}</div>
                            </td>
                            <td><x-badge :color="$u->isAdmin() ? 'primary' : 'neutral'">{{ $u->role->name }}</x-badge></td>
                            <td>
                                @if ($u->is_blocked)
                                    <x-badge color="danger"><x-icon name="ban" class="size-3.5" />Заблокирован</x-badge>
                                @else
                                    <x-badge color="success">Активен</x-badge>
                                @endif
                            </td>
                            <td class="text-right tabular-nums">{{ $u->decks_count }}</td>
                            <td class="whitespace-nowrap text-muted">{{ $u->created_at->format('d.m.Y') }}</td>
                            <td class="whitespace-nowrap text-muted">{{ $u->last_active_at?->format('d.m.Y H:i') ?? '—' }}</td>
                            <td class="whitespace-nowrap text-right">
                                @unless ($u->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.users.block', $u) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-ghost btn-icon" title="{{ $u->is_blocked ? 'Разблокировать' : 'Заблокировать' }}">
                                            <x-icon :name="$u->is_blocked ? 'lock-open' : 'ban'" />
                                        </button>
                                    </form>
                                @endunless
                                <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-ghost btn-icon" title="Изменить"><x-icon name="pencil" /></a>
                                @unless ($u->is(auth()->user()))
                                    <x-delete-button :action="route('admin.users.destroy', $u)" :confirm="'Удалить пользователя «'.$u->name.'» вместе с его наборами и прогрессом?'" />
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $users->links() }}
        @endif
    </div>
</x-layouts.app>
