{{--
    Основной макет: шапка, боковое меню (зависит от роли), рабочая область.
    Параметры: title — заголовок страницы, breadcrumbs — [подпись => адрес], слот actions — кнопки справа от заголовка.
--}}
@props(['title', 'breadcrumbs' => [], 'wide' => false])
@php($user = auth()->user())
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen" x-data="{ menu: false }">
    {{-- Шапка --}}
    <header class="sticky top-0 z-30 flex h-14 items-center gap-3 bg-ink px-4 text-white">
        <button class="btn btn-icon border-transparent text-white hover:bg-white/10 lg:hidden" @click="menu = !menu" aria-label="Меню">
            <x-icon name="menu" class="size-5" />
        </button>
        <a href="{{ route('home') }}" class="flex items-center gap-2 text-white no-underline hover:no-underline">
            <span class="flex size-8 items-center justify-center rounded-md bg-primary"><x-icon name="book-open" class="size-4.5" /></span>
            <span class="text-base font-semibold">Лексикон</span>
        </a>

        <div class="ml-auto flex items-center gap-2">
            @auth
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm hover:bg-white/10" @click="open = !open">
                        <span class="flex size-7 items-center justify-center rounded-full bg-white/15 text-xs font-semibold">{{ mb_substr($user->name, 0, 1) }}</span>
                        <span class="hidden text-left sm:block">
                            <span class="block leading-tight">{{ $user->name }}</span>
                            <span class="block text-xs leading-tight text-white/60">{{ $user->role->name }}</span>
                        </span>
                        <x-icon name="chevron-down" class="size-4 text-white/60" />
                    </button>
                    <div x-show="open" x-cloak class="card absolute right-0 mt-2 w-52 p-1 text-ink shadow-lg">
                        <a href="{{ route('profile.edit') }}" class="nav-link"><x-icon name="user" />Профиль</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="nav-link w-full"><x-icon name="log-out" />Выйти</button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn btn-sm border-white/20 bg-transparent text-white hover:bg-white/10"><x-icon name="log-in" />Войти</a>
                <a href="{{ route('register') }}" class="btn btn-sm btn-primary"><x-icon name="user-plus" />Регистрация</a>
            @endauth
        </div>
    </header>

    <div class="flex">
        {{-- Боковое меню --}}
        <aside class="fixed inset-y-0 top-14 z-20 w-60 shrink-0 -translate-x-full overflow-y-auto border-r border-line bg-surface p-3 transition-transform lg:sticky lg:h-[calc(100vh-3.5rem)] lg:translate-x-0"
               :class="menu && 'translate-x-0'">
            @include('partials.sidebar')
        </aside>
        <div x-show="menu" x-cloak class="fixed inset-0 top-14 z-10 bg-ink/30 lg:hidden" @click="menu = false"></div>

        {{-- Рабочая область --}}
        <main class="min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-8">
            <div class="mx-auto {{ $wide ? 'max-w-7xl' : 'max-w-6xl' }}">
                @if ($breadcrumbs)
                    <nav class="mb-2 flex flex-wrap items-center gap-1 text-sm text-muted" aria-label="Навигация">
                        @foreach ($breadcrumbs as $label => $url)
                            <a href="{{ $url }}" class="text-muted no-underline hover:text-ink">{{ $label }}</a>
                            <x-icon name="chevron-right" class="size-3.5" />
                        @endforeach
                        <span class="text-ink">{{ $title }}</span>
                    </nav>
                @endif

                <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                    <h1 class="text-2xl font-semibold">{{ $title }}</h1>
                    @isset($actions)
                        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
                    @endisset
                </div>

                <x-flash />
                <x-guest-progress />
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
