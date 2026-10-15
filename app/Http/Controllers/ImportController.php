<?php

namespace App\Http\Controllers;

use App\Exports\TemplateExport;
use App\Models\Deck;
use App\Services\CardImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Импорт слов в набор из файла CSV или XLSX.
 */
class ImportController extends Controller
{
    public function create(Deck $deck): View
    {
        Gate::authorize('update', $deck);

        return view('decks.import', ['deck' => $deck]);
    }

    public function store(Request $request, Deck $deck, CardImportService $importer): RedirectResponse
    {
        Gate::authorize('update', $deck);

        // Файл проверяется по расширению, типу содержимого и размеру (не более 2 МБ)
        $request->validate([
            'file' => ['required', 'file', 'max:2048', 'mimes:csv,txt,xlsx'],
        ]);

        $result = $importer->import($deck, $request->file('file'));

        $message = "Импортировано слов: {$result['imported']}. Пропущено повторов: {$result['skipped']}.";
        if ($result['errors']) {
            $message .= ' Строк с ошибками: '.count($result['errors']).'.';
        }

        // Зелёное сообщение — загружено всё, жёлтое — часть строк с ошибками, красное — не загружено ничего
        $type = $result['imported'] === 0 ? 'error' : ($result['errors'] ? 'warning' : 'success');

        return redirect()->route('decks.import', $deck)
            ->with($type, $message)
            ->with('importErrors', $result['errors']);
    }

    public function template(string $format): BinaryFileResponse
    {
        $writer = $format === 'csv' ? ExcelFormat::CSV : ExcelFormat::XLSX;

        return Excel::download(new TemplateExport, "shablon-importa.{$format}", $writer);
    }
}
