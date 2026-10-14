<x-layouts.app title="Профиль">
    <div class="grid max-w-4xl gap-4 lg:grid-cols-2">
        <form method="POST" action="{{ route('profile.update') }}" class="card p-6">
            @csrf @method('PUT')
            <h2 class="mb-4 font-semibold">Личные данные</h2>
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
                    <label class="label" for="daily_new_limit">Новых слов в день</label>
                    <input id="daily_new_limit" name="daily_new_limit" type="number" min="0" max="50" value="{{ old('daily_new_limit', $user->daily_new_limit) }}" required class="input w-32 @error('daily_new_limit') input-error @enderror">
                    <p class="hint">Сколько новых слов добавлять в тренировку каждый день (от 0 до 50).</p>
                    @error('daily_new_limit')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div class="text-sm text-muted">Роль: {{ $user->role->name }} · зарегистрирован {{ $user->created_at->format('d.m.Y') }}</div>
            </div>
            <button class="btn btn-primary mt-6"><x-icon name="check" />Сохранить</button>
        </form>

        <form method="POST" action="{{ route('profile.password') }}" class="card p-6">
            @csrf @method('PUT')
            <h2 class="mb-4 font-semibold">Смена пароля</h2>
            <div class="flex flex-col gap-4">
                <div>
                    <label class="label" for="current_password">Текущий пароль</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="input @error('current_password') input-error @enderror">
                    @error('current_password')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="password">Новый пароль</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password" class="input @error('password') input-error @enderror">
                    <p class="hint">Не менее 8 символов, буквы и цифры.</p>
                    @error('password')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="password_confirmation">Повторите новый пароль</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
                </div>
            </div>
            <button class="btn btn-primary mt-6"><x-icon name="lock-open" />Изменить пароль</button>
        </form>
    </div>
</x-layouts.app>
