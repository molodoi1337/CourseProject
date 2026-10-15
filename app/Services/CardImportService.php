<?php

namespace App\Services;

use App\Enums\PartOfSpeech;
use App\Imports\RowsImport;
use App\Models\Deck;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Импорт слов в набор из файла CSV или XLSX.
 */
class CardImportService
{
    public const MAX_ROWS = 1000;

    /** Названия столбцов, которые понимает импорт (русские и английские). */
    private const COLUMNS = [
        'word' => ['слово', 'word'],
        'translation' => ['перевод', 'translation'],
        'transcription' => ['транскрипция', 'transcription'],
        'part_of_speech' => ['часть речи', 'part of speech', 'part_of_speech'],
        'example' => ['пример', 'example'],
        'example_translation' => ['перевод примера', 'example translation', 'example_translation'],
    ];

    /**
     * @return array{imported: int, skipped: int, errors: array<int, string>}
     */
    public function import(Deck $deck, UploadedFile $file): array
    {
        $rows = $this->readRows($file);
        $header = array_shift($rows) ?? [];
        $columns = $this->mapColumns($header);

        if (! isset($columns['word'], $columns['translation'])) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => [
                1 => 'В первой строке файла должны быть заголовки столбцов, как минимум «слово» и «перевод». Скачайте шаблон.',
            ]];
        }

        if (count($rows) > self::MAX_ROWS) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => [
                1 => 'В файле больше '.self::MAX_ROWS.' строк. Разделите его на несколько файлов.',
            ]];
        }

        $existing = $deck->cards()->pluck('word')->map(fn ($w) => mb_strtolower($w))->flip();
        $result = ['imported' => 0, 'skipped' => 0, 'errors' => []];
        $toInsert = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2; // номер строки в файле (первая строка — заголовки)
            $data = $this->rowToData($row, $columns);

            if (implode('', $data) === '') {
                continue; // пустая строка
            }

            $validator = Validator::make($data, [
                'word' => ['required', 'string', 'max:100'],
                'translation' => ['required', 'string', 'max:255'],
                'transcription' => ['nullable', 'string', 'max:100'],
                'example' => ['nullable', 'string', 'max:500'],
                'example_translation' => ['nullable', 'string', 'max:500'],
            ]);

            if ($validator->fails()) {
                $result['errors'][$line] = implode(' ', $validator->errors()->all());

                continue;
            }

            $key = mb_strtolower($data['word']);
            if ($existing->has($key)) {
                $result['skipped']++;

                continue;
            }
            $existing->put($key, true);

            $data['part_of_speech'] = PartOfSpeech::fromText($data['part_of_speech'])?->value;
            $data['transcription'] = trim((string) $data['transcription'], ' []/') ?: null;
            $toInsert[] = $data;
        }

        // Все корректные строки сохраняются одной транзакцией
        DB::transaction(function () use ($deck, $toInsert) {
            foreach ($toInsert as $data) {
                $deck->cards()->create($data);
            }
        });
        $result['imported'] = count($toInsert);

        return $result;
    }

    private function readRows(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'xlsx') {
            $import = new RowsImport;
            Excel::import($import, $file, null, \Maatwebsite\Excel\Excel::XLSX);

            return $import->rows;
        }

        // CSV: определяем кодировку (Excel в Windows сохраняет CSV в Windows-1251) и разделитель
        $content = file_get_contents($file->getRealPath());
        $encoding = mb_check_encoding($content, 'UTF-8') ? 'UTF-8' : 'Windows-1251';
        $firstLine = strtok($content, "\n");
        $delimiter = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';

        $import = new RowsImport($delimiter, $encoding);
        Excel::import($import, $file, null, \Maatwebsite\Excel\Excel::CSV);

        return $import->rows;
    }

    /** Определяет, в каком столбце файла находится каждое поле. */
    private function mapColumns(array $header): array
    {
        $map = [];
        foreach ($header as $index => $title) {
            // Убираем метку BOM и лишние пробелы
            $title = mb_strtolower(trim(str_replace("\u{FEFF}", '', (string) $title)));
            foreach (self::COLUMNS as $field => $names) {
                if (in_array($title, $names, true)) {
                    $map[$field] = $index;
                }
            }
        }

        return $map;
    }

    private function rowToData(array $row, array $columns): array
    {
        $data = [];
        foreach (array_keys(self::COLUMNS) as $field) {
            $value = isset($columns[$field]) ? trim((string) ($row[$columns[$field]] ?? '')) : '';
            $data[$field] = $value === '' ? null : $value;
        }

        return $data;
    }
}
