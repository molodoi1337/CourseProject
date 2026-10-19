{{-- Макет страниц входа и регистрации: форма по центру --}}
@props(['title'])
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
    <a href="{{ route('home') }}" class="mb-6 flex items-center gap-2 text-ink no-underline hover:no-underline">
        <span class="flex size-9 items-center justify-center rounded-md bg-primary text-white"><x-icon name="book-open" class="size-5" /></span>
        <span class="text-xl font-semibold">Лексикон</span>
    </a>
    <div class="card w-full max-w-md p-6 sm:p-8">
        <h1 class="mb-6 text-xl font-semibold">{{ $title }}</h1>
        <x-flash />
        <x-guest-progress auth />
        {{ $slot }}
    </div>
    @guest
        <a href="{{ route('catalog.index') }}" class="mt-6 text-sm">Учить слова без регистрации</a>
    @endguest
</body>
</html>
