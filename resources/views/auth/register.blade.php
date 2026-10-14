<x-layouts.auth title="Регистрация">
    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4" novalidate>
        @csrf
        <div>
            <label class="label" for="name">Имя</label>
            <input id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                   class="input @error('name') input-error @enderror">
            @error('name')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="email">Электронная почта</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username"
                   class="input @error('email') input-error @enderror">
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password">Пароль</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                   class="input @error('password') input-error @enderror">
            <p class="hint">Не менее 8 символов, буквы и цифры.</p>
            @error('password')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password_confirmation">Повторите пароль</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
        </div>
        <button class="btn btn-primary w-full" type="submit"><x-icon name="user-plus" />Зарегистрироваться</button>
        <p class="text-center text-sm text-muted">Уже есть аккаунт? <a href="{{ route('login') }}">Войдите</a></p>
    </form>
</x-layouts.auth>
