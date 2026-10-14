{{-- Заголовок столбца таблицы с сортировкой по возрастанию/убыванию --}}
@props(['column', 'label', 'default' => false, 'defaultDir' => 'asc'])
@php
    $active = request('sort') === $column || (! request('sort') && $default);
    $dir = request('dir', $defaultDir);
    $next = $active && $dir === 'asc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['sort' => $column, 'dir' => $next, 'page' => null]);
@endphp
<a href="{{ $url }}" class="inline-flex items-center gap-1 text-muted no-underline hover:text-ink hover:no-underline {{ $active ? 'text-ink' : '' }}">
    {{ $label }}
    @if ($active)
        <x-icon :name="$dir === 'asc' ? 'arrow-up' : 'arrow-down'" class="size-3.5" />
    @else
        <x-icon name="arrow-up-down" class="size-3.5 opacity-50" />
    @endif
</a>
