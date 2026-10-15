<x-layouts.app title="Импорт слов" :breadcrumbs="['Мои наборы' => route('decks.index'), $deck->title => route('decks.show', $deck)]">
    <div class="grid gap-4 lg:grid-cols-[1fr_1fr]">
        <form method="POST" action="{{ route('decks.import', $deck) }}" enctype="multipart/form-data" class="card p-6">
            @csrf
            <h2 class="mb-4 font-semibold">Загрузка файла</h2>
            <label class="label" for="file">Файл CSV или XLSX (до 2 МБ)</label>
            <input id="file" name="file" type="file" accept=".csv,.xlsx" required
                   class="input h-auto py-1.5 file:mr-3 file:rounded file:border-0 file:bg-primary-soft file:px-3 file:py-1 file:text-sm file:text-primary-ink @error('file') input-error @enderror">
            @error('file')<p class="error">{{ $message }}</p>@enderror
            <div class="mt-4 flex gap-2">
                <button class="btn btn-primary"><x-icon name="upload" />Импортировать</button>
                <a href="{{ route('decks.show', $deck) }}" class="btn btn-secondary">К набору</a>
            </div>
        </form>

        <div class="card p-6 text-sm">
            <h2 class="mb-2 font-semibold">Требования к файлу</h2>
            <ul class="mb-4 list-disc space-y-1 pl-5 text-muted">
                <li>Первая строка — заголовки столбцов: <b>слово</b>, <b>перевод</b> (обязательные), транскрипция, часть речи, пример, перевод примера.</li>
                <li>Разделитель в CSV — точка с запятой или запятая; кодировка UTF-8 или Windows-1251.</li>
                <li>Слова, которые уже есть в наборе, пропускаются.</li>
                <li>Не более 1000 строк в одном файле.</li>
            </ul>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('import.template', 'xlsx') }}" class="btn btn-secondary btn-sm"><x-icon name="file-spreadsheet" />Шаблон XLSX</a>
                <a href="{{ route('import.template', 'csv') }}" class="btn btn-secondary btn-sm"><x-icon name="file-text" />Шаблон CSV</a>
            </div>
        </div>
    </div>

    @if (session('importErrors'))
        <div class="card mt-4 overflow-x-auto">
            <div class="border-b border-line px-4 py-3 font-semibold text-danger-ink">Строки с ошибками (не импортированы)</div>
            <table class="table">
                <thead><tr><th class="w-28">Строка</th><th>Ошибка</th></tr></thead>
                <tbody>
                    @foreach (session('importErrors') as $line => $message)
                        <tr><td class="tabular-nums">{{ $line }}</td><td>{{ $message }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
