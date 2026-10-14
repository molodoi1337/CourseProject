{{-- Кнопка удаления с подтверждением --}}
@props(['action', 'confirm' => 'Удалить запись? Действие нельзя отменить.', 'label' => null, 'method' => 'DELETE'])
<form method="POST" action="{{ $action }}" class="inline" onsubmit="return confirm(@js($confirm))">
    @csrf
    @method($method)
    <button type="submit" {{ $attributes->merge(['class' => $label ? 'btn btn-danger' : 'btn btn-ghost btn-icon hover:text-danger-ink']) }} title="{{ $label ?? 'Удалить' }}">
        <x-icon name="trash-2" />{{ $label }}
    </button>
</form>
