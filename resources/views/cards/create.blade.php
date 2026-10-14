<x-layouts.app title="Новое слово" :breadcrumbs="['Мои наборы' => route('decks.index'), $deck->title => route('decks.show', $deck)]">
    <form method="POST" action="{{ route('decks.cards.store', $deck) }}" class="card max-w-3xl p-6">
        @include('cards.form')
        <div class="mt-6 flex flex-wrap gap-2">
            <button class="btn btn-primary"><x-icon name="check" />Сохранить</button>
            <button class="btn btn-secondary" name="add_another" value="1"><x-icon name="plus" />Сохранить и добавить ещё</button>
            <a href="{{ route('decks.show', $deck) }}" class="btn btn-ghost">Отмена</a>
        </div>
    </form>
</x-layouts.app>
