<?php

namespace App\Http\Controllers;

use App\Exports\DeckExport;
use App\Models\Deck;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Экспорт слов набора в CSV, XLSX и JSON.
 */
class ExportController extends Controller
{
    public function deck(Deck $deck, string $format): Response
    {
        Gate::authorize('view', $deck);
        $fileName = (Str::slug($deck->title) ?: 'deck').'.'.$format;

        if ($format === 'json') {
            $data = [
                'title' => $deck->title,
                'description' => $deck->description,
                'language' => $deck->language->code,
                'level' => $deck->level?->value,
                'exported_at' => now()->toIso8601String(),
                'cards' => $deck->cards()->orderBy('id')->get()->map(fn ($c) => [
                    'word' => $c->word,
                    'translation' => $c->translation,
                    'transcription' => $c->transcription,
                    'part_of_speech' => $c->part_of_speech?->value,
                    'example' => $c->example,
                    'example_translation' => $c->example_translation,
                ]),
            ];

            return response()->streamDownload(
                fn () => print (json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)),
                $fileName,
                ['Content-Type' => 'application/json; charset=utf-8'],
            );
        }

        $writer = $format === 'csv' ? ExcelFormat::CSV : ExcelFormat::XLSX;

        return Excel::download(new DeckExport($deck), $fileName, $writer);
    }
}
