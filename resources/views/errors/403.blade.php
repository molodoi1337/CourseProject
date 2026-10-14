<x-layouts.auth title="Доступ запрещён">
    <p class="mb-2 text-5xl font-semibold text-primary">403</p>
    <p class="mb-6 text-sm text-muted">{{ __($exception?->getMessage() ?: 'У вас нет прав для просмотра этой страницы.') }}</p>
    <a href="{{ url('/') }}" class="btn btn-primary"><x-icon name="house" />На главную</a>
</x-layouts.auth>
