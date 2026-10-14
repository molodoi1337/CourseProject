<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;

/**
 * Чтение строк файла CSV или XLSX в массив. Обработка строк — в CardImportService.
 */
class RowsImport implements ToArray, WithCustomCsvSettings
{
    public array $rows = [];

    public function __construct(
        private string $delimiter = ';',
        private string $encoding = 'UTF-8',
    ) {}

    public function array(array $array): void
    {
        $this->rows = $array;
    }

    public function getCsvSettings(): array
    {
        return ['delimiter' => $this->delimiter, 'input_encoding' => $this->encoding];
    }
}
