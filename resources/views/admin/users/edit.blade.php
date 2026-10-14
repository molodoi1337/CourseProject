<x-layouts.app title="Изменение пользователя" :breadcrumbs="['Администрирование' => route('admin.dashboard'), 'Пользователи' => route('admin.users.index')]">
    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="card max-w-xl p-6">
        @csrf @method('PUT')
        <div class="flex flex-col gap-4">
            <div>
                <label class="label" for="name">Имя</label>
                <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="input @error('name') input-error @enderror">
                @error('name')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="email">Электронная почта</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="input @error('email') input-error @enderror">
                @error('email')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="role_id">Роль</label>
                <select id="role_id" name="role_id" class="input @error('role_id') input-error @enderror">
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected(old('role_id', $user->role_id) == $role->id)>{{ $role->name }}</option>
                    @endforeach
                </select>
                @error('role_id')<p class="error">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="hidden" name="is_blocked" value="0">
                <input type="checkbox" name="is_blocked" value="1" class="checkbox" @checked(old('is_blocked', $user->is_blocked))>
                Учётная запись заблокирована
            </label>
            <div class="text-sm text-muted">Зарегистрирован {{ $user->created_at->format('d.m.Y') }}, последняя активность: {{ $user->last_active_at?->format('d.m.Y H:i') ?? '—' }}</div>
        </div>
        <div class="mt-6 flex gap-2">
            <button class="btn btn-primary"><x-icon name="check" />Сохранить</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</x-layouts.app>
