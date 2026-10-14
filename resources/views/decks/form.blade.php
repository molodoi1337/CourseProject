{{-- Общая форма создания и изменения набора --}}
@csrf
<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label class="label" for="title">Название *</label>
        <input id="title" name="title" value="{{ old('title', $deck->title) }}" required maxlength="120" class="input @error('title') input-error @enderror">
        @error('title')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label class="label" for="description">Описание</label>
        <textarea id="description" name="description" rows="3" maxlength="500" class="input @error('description') input-error @enderror">{{ old('description', $deck->description) }}</textarea>
        @error('description')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="language_id">Изучаемый язык *</label>
        <select id="language_id" name="language_id" required class="input @error('language_id') input-error @enderror">
            <option value="">Выберите язык</option>
            @foreach ($languages as $language)
                <option value="{{ $language->id }}" @selected(old('language_id', $deck->language_id) == $language->id)>{{ $language->name }}</option>
            @endforeach
        </select>
        @error('language_id')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="level">Уровень</label>
        <select id="level" name="level" class="input @error('level') input-error @enderror">
            <option value="">Не указан</option>
            @foreach ($levels as $level)
                <option value="{{ $level->value }}" @selected(old('level', $deck->level?->value) === $level->value)>{{ $level->label() }}</option>
            @endforeach
        </select>
        @error('level')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="category_id">Категория</label>
        <select id="category_id" name="category_id" class="input @error('category_id') input-error @enderror">
            <option value="">Без категории</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $deck->category_id) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        @error('category_id')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="flex items-end">
        <label class="flex h-9 items-center gap-2 text-sm">
            <input type="hidden" name="is_public" value="0">
            <input type="checkbox" name="is_public" value="1" class="checkbox" @checked(old('is_public', $deck->is_public))>
            Опубликовать в каталоге
        </label>
    </div>
</div>
