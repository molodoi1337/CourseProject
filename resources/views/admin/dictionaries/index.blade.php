{{-- Справочник (языки или категории). Параметры: $route, $title, $single, $hasCode --}}
<x-layouts.app :title="$title" :breadcrumbs="['Администрирование' => route('admin.dashboard')]">
    <form method="POST" action="{{ route($route.'.store') }}" class="card mb-4 flex flex-wrap items-end gap-3 p-4">
        @csrf
        @if ($hasCode)
            <div class="w-32">
                <label class="label" for="code">Код</label>
                <input id="code" name="code" value="{{ old('code') }}" placeholder="en" maxlength="5" class="input @error('code') input-error @enderror">
                @error('code')<p class="error">{{ $message }}</p>@enderror
            </div>
        @endif
        <div class="min-w-56 flex-1">
            <label class="label" for="name">Название</label>
            <input id="name" name="name" value="{{ old('name') }}" maxlength="60" class="input @error('name') input-error @enderror">
            @error('name')<p class="error">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-primary"><x-icon name="plus" />Добавить {{ $single }}</button>
    </form>

    <x-filter-bar :reset="route($route.'.index')">
        <x-search-input placeholder="Название" />
    </x-filter-bar>

    <div class="card overflow-x-auto">
        @if ($items->isEmpty())
            <x-empty icon="tags" text="Записей не найдено." />
        @else
            <table class="table">
                <thead>
                    <tr>
                        @if ($hasCode)<th class="w-24"><x-sort-link column="code" label="Код" /></th>@endif
                        <th><x-sort-link column="name" label="Название" :default="true" /></th>
                        <th class="text-right"><x-sort-link column="decks_count" label="Наборов" /></th>
                        <th class="w-28"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            @if ($hasCode)<td><x-badge>{{ $item->code }}</x-badge></td>@endif
                            <td class="font-medium">{{ $item->name }}</td>
                            <td class="text-right tabular-nums">{{ $item->decks_count }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ route($route.'.edit', $item) }}" class="btn btn-ghost btn-icon" title="Изменить"><x-icon name="pencil" /></a>
                                <x-delete-button :action="route($route.'.destroy', $item)" :confirm="'Удалить «'.$item->name.'»?'" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $items->links() }}
        @endif
    </div>
</x-layouts.app>
