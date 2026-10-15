<?php

namespace App\Exports;

use App\Models\Card;
use App\Models\Deck;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Выгрузка слов набора в XLSX или CSV. Формат совпадает с форматом импорта,
 * поэтому выгруженный файл можно загрузить обратно в другой набор.
 */
class DeckExport implements FromCollection, ShouldAutoSize, WithCustomCsvSettings, WithHeadings, WithMapping, WithStyles, WithTitle
{
    public const HEADINGS = ['слово', 'перевод', 'транскрипция', 'часть речи', 'пример', 'перевод примера'];

    public function __construct(private Deck $deck) {}

    public function collection(): Enumerable
    {
        return $this->deck->cards()->orderBy('id')->get();
    }

    public function headings(): array
    {
        return self::HEADINGS;
    }

    /** @param Card $card */
    public function map(mixed $card): array
    {
        return [
            $card->word,
            $card->translation,
            $card->transcription,
            $card->part_of_speech?->label(),
            $card->example,
            $card->example_translation,
        ];
    }

    public function title(): string
    {
        return 'Слова';
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    /** CSV с разделителем «;» и меткой BOM корректно открывается в русской версии Excel. */
    public function getCsvSettings(): array
    {
        return ['delimiter' => ';', 'use_bom' => true];
    }
}
