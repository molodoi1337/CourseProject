@props(['icon' => 'info', 'text'])
<div class="flex flex-col items-center gap-3 px-6 py-12 text-center">
    <div class="flex size-12 items-center justify-center rounded-full bg-page text-muted"><x-icon :name="$icon" class="size-6" /></div>
    <p class="max-w-md text-sm text-muted">{{ $text }}</p>
    {{ $slot }}
</div>
