<x-layouts.app title="Изменение слова" :breadcrumbs="['Мои наборы' => route('decks.index'), $deck->title => route('decks.show', $deck)]">
    <form method="POST" action="{{ route('cards.update', $card) }}" class="card max-w-3xl p-6">
        @method('PUT')
        @include('cards.form')
        <div class="mt-6 flex gap-2">
            <button class="btn btn-primary"><x-icon name="check" />Сохранить</button>
            <a href="{{ route('decks.show', $deck) }}" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</x-layouts.app>
