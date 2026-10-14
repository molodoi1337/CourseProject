{{-- Панель поиска и фильтров. Кнопка «Сбросить» ведёт на страницу без параметров. --}}
@props(['reset'])
<form method="GET" {{ $attributes->merge(['class' => 'card mb-4 flex flex-wrap items-end gap-3 p-4']) }}>
    @if (request('sort'))
        <input type="hidden" name="sort" value="{{ request('sort') }}">
        <input type="hidden" name="dir" value="{{ request('dir') }}">
    @endif
    {{ $slot }}
    <div class="flex gap-2">
        <button class="btn btn-primary" type="submit"><x-icon name="funnel" />Применить</button>
        <a class="btn btn-secondary" href="{{ $reset }}"><x-icon name="x" />Сбросить</a>
    </div>
</form>
