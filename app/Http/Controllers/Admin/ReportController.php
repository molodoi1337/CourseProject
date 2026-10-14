<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ArraySheet;
use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Сводный отчёт по пользователям.
 */
class ReportController extends Controller
{
    public function users(Request $request, string $format, ReportService $reports): Response
    {
        $data = $request->validate([
            'from' => ['required', 'date', 'before_or_equal:to'],
            'to' => ['required', 'date', 'before_or_equal:today'],
        ]);
        $from = Carbon::parse($data['from']);
        $to = Carbon::parse($data['to']);
        $rows = $reports->users($from, $to);
        $fileName = 'otchet-po-polzovatelyam-'.$to->format('Y-m-d').'.'.$format;

        if ($format === 'xlsx') {
            return Excel::download(
                new ArraySheet('Пользователи', ReportService::USER_HEADINGS, $rows->map(fn ($r) => array_values($r))->all()),
                $fileName,
            );
        }

        return Pdf::loadView('reports.users', [
            'rows' => $rows,
            'from' => $from,
            'to' => $to,
            'headings' => ReportService::USER_HEADINGS,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape')->download($fileName);
    }
}
