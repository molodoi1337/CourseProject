{{-- Общая форма слова --}}
@csrf
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label class="label" for="word">Слово *</label>
        <input id="word" name="word" value="{{ old('word', $card->word) }}" required maxlength="100" autofocus class="input @error('word') input-error @enderror">
        @error('word')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="transcription">Транскрипция</label>
        <input id="transcription" name="transcription" value="{{ old('transcription', $card->transcription) }}" maxlength="100" placeholder="ˈwɔːtə" class="input @error('transcription') input-error @enderror">
        @error('transcription')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="translation">Перевод *</label>
        <input id="translation" name="translation" value="{{ old('translation', $card->translation) }}" required maxlength="255" class="input @error('translation') input-error @enderror">
        @error('translation')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="part_of_speech">Часть речи</label>
        <select id="part_of_speech" name="part_of_speech" class="input @error('part_of_speech') input-error @enderror">
            <option value="">Не указана</option>
            @foreach ($partsOfSpeech as $pos)
                <option value="{{ $pos->value }}" @selected(old('part_of_speech', $card->part_of_speech?->value) === $pos->value)>{{ $pos->label() }}</option>
            @endforeach
        </select>
        @error('part_of_speech')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="example">Пример употребления</label>
        <textarea id="example" name="example" rows="2" maxlength="500" class="input @error('example') input-error @enderror">{{ old('example', $card->example) }}</textarea>
        @error('example')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="example_translation">Перевод примера</label>
        <textarea id="example_translation" name="example_translation" rows="2" maxlength="500" class="input @error('example_translation') input-error @enderror">{{ old('example_translation', $card->example_translation) }}</textarea>
        @error('example_translation')<p class="error">{{ $message }}</p>@enderror
    </div>
</div>
