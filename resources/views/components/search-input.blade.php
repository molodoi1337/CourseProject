@props(['placeholder' => 'Поиск'])
<div class="min-w-56 flex-1">
    <label class="label" for="q">Поиск</label>
    <div class="relative">
        <x-icon name="search" class="pointer-events-none absolute top-2.5 left-3 text-muted" />
        <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="{{ $placeholder }}" class="input pl-9">
    </div>
</div>
