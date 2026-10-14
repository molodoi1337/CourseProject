{{-- Состав меню зависит от роли пользователя --}}
@php
    $link = fn (string $pattern) => request()->routeIs($pattern) ? 'nav-link active' : 'nav-link';
    $user = auth()->user();
@endphp
<nav class="flex flex-col gap-0.5">
    @guest
        <a href="{{ route('home') }}" class="{{ $link('home') }}"><x-icon name="house" />Главная</a>
        <a href="{{ route('catalog.index') }}" class="{{ $link('catalog.*') }}"><x-icon name="library" />Каталог наборов</a>
        <div class="nav-title">Аккаунт</div>
        <a href="{{ route('login') }}" class="{{ $link('login') }}"><x-icon name="log-in" />Вход</a>
        <a href="{{ route('register') }}" class="{{ $link('register') }}"><x-icon name="user-plus" />Регистрация</a>
    @else
        <a href="{{ route('dashboard') }}" class="{{ $link('dashboard') }}"><x-icon name="layout-dashboard" />Главная</a>
        <a href="{{ route('study') }}" class="{{ $link('study') }}"><x-icon name="play" />Тренировка</a>
        <a href="{{ route('decks.index') }}" class="{{ $link('decks.*') }}"><x-icon name="book-open" />Мои наборы</a>
        <a href="{{ route('catalog.index') }}" class="{{ $link('catalog.*') }}"><x-icon name="library" />Каталог наборов</a>
        <a href="{{ route('stats') }}" class="{{ $link('stats') }}"><x-icon name="chart-column" />Статистика</a>
        <a href="{{ route('profile.edit') }}" class="{{ $link('profile.*') }}"><x-icon name="user" />Профиль</a>

        @if ($user->isAdmin())
            <div class="nav-title">Администрирование</div>
            <a href="{{ route('admin.dashboard') }}" class="{{ $link('admin.dashboard') }}"><x-icon name="shield" />Панель</a>
            <a href="{{ route('admin.users.index') }}" class="{{ $link('admin.users.*') }}"><x-icon name="users" />Пользователи</a>
            <a href="{{ route('admin.decks.index') }}" class="{{ $link('admin.decks.*') }}"><x-icon name="globe" />Публичные наборы</a>
            <a href="{{ route('admin.languages.index') }}" class="{{ $link('admin.languages.*') }}"><x-icon name="languages" />Языки</a>
            <a href="{{ route('admin.categories.index') }}" class="{{ $link('admin.categories.*') }}"><x-icon name="tags" />Категории</a>
        @endif
    @endguest
</nav>
