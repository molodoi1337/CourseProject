<x-layouts.auth title="Вход">
    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4" novalidate>
        @csrf
        <div>
            <label class="label" for="email">Электронная почта</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   class="input @error('email') input-error @enderror">
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password">Пароль</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   class="input @error('password') input-error @enderror">
            @error('password')<p class="error">{{ $message }}</p>@enderror
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember" value="1" class="checkbox"> Запомнить меня
        </label>
        <button class="btn btn-primary w-full" type="submit"><x-icon name="log-in" />Войти</button>
        <p class="text-center text-sm text-muted">Нет аккаунта? <a href="{{ route('register') }}">Зарегистрируйтесь</a></p>
    </form>
</x-layouts.auth>
