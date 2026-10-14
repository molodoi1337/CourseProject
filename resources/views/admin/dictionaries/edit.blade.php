<x-layouts.app :title="'Изменить: '.$item->name" :breadcrumbs="['Администрирование' => route('admin.dashboard'), $title => route($route.'.index')]">
    <form method="POST" action="{{ route($route.'.update', $item) }}" class="card max-w-xl p-6">
        @csrf @method('PUT')
        <div class="flex flex-col gap-4">
            @if ($hasCode)
                <div>
                    <label class="label" for="code">Код (ISO 639-1)</label>
                    <input id="code" name="code" value="{{ old('code', $item->code) }}" maxlength="5" class="input w-32 @error('code') input-error @enderror">
                    <p class="hint">Используется для озвучивания слов: en, de, fr, es, it…</p>
                    @error('code')<p class="error">{{ $message }}</p>@enderror
                </div>
            @endif
            <div>
                <label class="label" for="name">Название</label>
                <input id="name" name="name" value="{{ old('name', $item->name) }}" maxlength="60" class="input @error('name') input-error @enderror">
                @error('name')<p class="error">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="mt-6 flex gap-2">
            <button class="btn btn-primary"><x-icon name="check" />Сохранить</button>
            <a href="{{ route($route.'.index') }}" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</x-layouts.app>
