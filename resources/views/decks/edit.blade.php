<x-layouts.app title="Изменение набора" :breadcrumbs="['Мои наборы' => route('decks.index'), $deck->title => route('decks.show', $deck)]">
    <form method="POST" action="{{ route('decks.update', $deck) }}" class="card mb-4 max-w-3xl p-6">
        @method('PUT')
        @include('decks.form')
        <div class="mt-6 flex gap-2">
            <button class="btn btn-primary"><x-icon name="check" />Сохранить</button>
            <a href="{{ route('decks.show', $deck) }}" class="btn btn-secondary">Отмена</a>
        </div>
    </form>

    <div class="card max-w-3xl border-danger/30 p-6">
        <h2 class="mb-1 font-semibold">Удаление набора</h2>
        <p class="mb-4 text-sm text-muted">Будут удалены все слова набора и прогресс их изучения у всех пользователей.</p>
        <x-delete-button :action="route('decks.destroy', $deck)" label="Удалить набор" :confirm="'Удалить набор «'.$deck->title.'» со всеми словами?'" />
    </div>
</x-layouts.app>
