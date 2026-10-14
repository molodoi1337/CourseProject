<?php

namespace App\Http\Controllers;

use App\Enums\CardStatus;
use App\Exports\ProgressReportExport;
use App\Services\ReportService;
use App\Services\StatsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Статистика обучения и отчёт о прогрессе.
 */
class StatsController extends Controller
{
    public function index(Request $request, StatsService $stats): View
    {
        $user = $request->user();
        $days = in_array($request->integer('days'), [7, 30, 90], true) ? $request->integer('days') : 30;
        $from = today()->subDays($days - 1);

        $byDay = $stats->reviewsByDay($user, $from, today());
        $forecast = $stats->forecast($user, 14);
        $statuses = $stats->statusCounts($user);

        // Данные для графиков Chart.js
        $charts = [
            'reviews' => [
                'labels' => $byDay->keys()->map(fn ($d) => Carbon::parse($d)->format('d.m'))->all(),
                'correct' => $byDay->pluck('correct')->all(),
                'wrong' => $byDay->map(fn ($d) => $d['total'] - $d['correct'])->values()->all(),
            ],
            'accuracy' => [
                'labels' => $byDay->keys()->map(fn ($d) => Carbon::parse($d)->format('d.m'))->all(),
                'values' => $byDay->map(fn ($d) => $d['total'] ? round($d['correct'] * 100 / $d['total']) : null)->values()->all(),
            ],
            'forecast' => [
                'labels' => $forecast->keys()->map(fn ($d) => Carbon::parse($d)->format('d.m'))->all(),
                'values' => $forecast->values()->all(),
            ],
            'statuses' => [
                'labels' => array_map(fn ($s) => $s->label(), CardStatus::cases()),
                'values' => array_values($statuses),
            ],
        ];

        return view('stats.index', [
            'days' => $days,
            'summary' => $stats->summary($user, $from, today()),
            'statuses' => $statuses,
            'streak' => $stats->streak($user),
            'hardest' => $stats->hardestWords($user),
            'charts' => $charts,
        ]);
    }

    public function report(Request $request, string $format, ReportService $reports): Response
    {
        $data = $request->validate([
            'from' => ['required', 'date', 'before_or_equal:to'],
            'to' => ['required', 'date', 'before_or_equal:today'],
        ]);
        $from = Carbon::parse($data['from']);
        $to = Carbon::parse($data['to']);

        $report = $reports->progress($request->user(), $from, $to);
        $fileName = 'otchet-o-progresse-'.$to->format('Y-m-d').'.'.$format;

        if ($format === 'xlsx') {
            return Excel::download(new ProgressReportExport($report), $fileName);
        }

        return Pdf::loadView('reports.progress', $report)->download($fileName);
    }
}
