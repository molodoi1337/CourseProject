@props(['label', 'value', 'icon' => null, 'color' => 'primary', 'hint' => null])
@php
    // Полные имена классов, чтобы Tailwind включил их в итоговый CSS
    $tones = [
        'primary' => 'bg-primary-soft text-primary',
        'success' => 'bg-success-soft text-success-ink',
        'warning' => 'bg-warning-soft text-warning-ink',
        'danger' => 'bg-danger-soft text-danger-ink',
    ];
@endphp
<div class="card flex items-start gap-4 p-4">
    @if ($icon)
        <div class="flex size-10 shrink-0 items-center justify-center rounded-md {{ $tones[$color] }}"><x-icon :name="$icon" class="size-5" /></div>
    @endif
    <div class="min-w-0">
        <div class="text-sm text-muted">{{ $label }}</div>
        <div class="text-2xl font-semibold">{{ $value }}</div>
        @if ($hint)<div class="text-xs text-muted">{{ $hint }}</div>@endif
    </div>
</div>
