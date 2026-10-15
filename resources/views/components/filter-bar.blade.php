{{--
    Панель поиска и фильтров.
    Выпадающие списки, флажки и переключатели применяются сразу при изменении
    (с задержкой 0,4 с, чтобы можно было отметить несколько флажков подряд).
    Текстовый поиск применяется по Enter или кнопкой «Применить».
    Пустые поля не попадают в адрес страницы. Кнопка «Сбросить» ведёт на страницу без параметров.
--}}
@props(['reset'])
<form method="GET"
      x-data
      @change.debounce.400ms="if ($event.target.matches('select, input[type=checkbox], input[type=radio]')) $el.requestSubmit()"
      @submit="[...$el.elements].forEach(e => { if (e.name && e.value === '') e.disabled = true })"
      @pageshow.window="[...$el.elements].forEach(e => e.disabled = false)"
      {{ $attributes->merge(['class' => 'card mb-4 flex flex-wrap items-end gap-3 p-4']) }}>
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
