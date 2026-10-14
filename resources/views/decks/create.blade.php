<x-layouts.app title="Новый набор" :breadcrumbs="['Мои наборы' => route('decks.index')]">
    <form method="POST" action="{{ route('decks.store') }}" class="card max-w-3xl p-6">
        @include('decks.form')
        <div class="mt-6 flex gap-2">
            <button class="btn btn-primary"><x-icon name="check" />Создать набор</button>
            <a href="{{ route('decks.index') }}" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</x-layouts.app>
