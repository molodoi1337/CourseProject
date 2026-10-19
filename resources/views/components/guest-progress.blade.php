{{--
    Напоминание гостю, который уже начал учить слова: прогресс хранится только в сессии.
    Параметр auth — вариант для страниц входа и регистрации.
--}}
@props(['auth' => false])
@use('App\Support\Format')
@php($words = auth()->guest() ? app(\App\Services\GuestProgressService::class)->wordsCount() : 0)
@if ($words)
    @php($wordsText = $words.' '.Format::plural($words, 'слово', 'слова', 'слов'))
    <div class="mb-4 flex items-start gap-3 rounded-md border border-primary/30 bg-primary-soft px-4 py-3 text-sm" role="status">
        <x-icon name="info" class="mt-0.5 shrink-0 text-primary" />
        @if ($auth)
            <span>Вы уже учите {{ $wordsText }} без регистрации — прогресс сохранится в учётной записи.</span>
        @else
            <span>
                Вы учите {{ $wordsText }} без регистрации. Прогресс хранится только в этом браузере и пропадёт
                через {{ Format::minutes(config('session.lifetime')) }} без занятий.
                <a href="{{ route('register') }}">Зарегистрируйтесь</a> или <a href="{{ route('login') }}">войдите</a>, чтобы не потерять его.
            </span>
        @endif
    </div>
@endif
