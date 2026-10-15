<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Шаблон файла для импорта слов с двумя строками-примерами.
 */
class TemplateExport implements FromCollection, ShouldAutoSize, WithCustomCsvSettings, WithHeadings, WithStyles
{
    public function collection(): Enumerable
    {
        return new Collection([
            ['cat', 'кошка', 'kæt', 'существительное', 'The cat is sleeping.', 'Кошка спит.'],
            ['run', 'бегать', 'rʌn', 'глагол', 'I run every morning.', 'Я бегаю каждое утро.'],
        ]);
    }

    public function headings(): array
    {
        return DeckExport::HEADINGS;
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    public function getCsvSettings(): array
    {
        return ['delimiter' => ';', 'use_bom' => true];
    }
}
