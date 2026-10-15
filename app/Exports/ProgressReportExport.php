<?php

namespace App\Exports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Отчёт о прогрессе ученика в формате XLSX (три листа).
 */
class ProgressReportExport implements Export, WithMultipleSheets
{
    public function __construct(private array $report) {}

    public function sheets(): array
    {
        $r = $this->report;

        $summary = [
            ['Ученик', $r['user']->name],
            ['Период', $r['from']->format('d.m.Y').' — '.$r['to']->format('d.m.Y')],
            ['Повторений за период', $r['summary']['reviews']],
            ['Правильных ответов', $r['summary']['correct']],
            ['Доля правильных ответов, %', $r['summary']['accuracy']],
            ['Дней с тренировками', $r['summary']['days_active']],
            ['Новых слов', $r['statuses']['new']],
            ['Изучается слов', $r['statuses']['learning']],
            ['Выучено слов', $r['statuses']['learned']],
        ];

        $byDay = $r['byDay']->map(fn ($d, $day) => [
            Carbon::parse($day)->format('d.m.Y'), $d['total'], $d['correct'], $d['total'] - $d['correct'],
        ])->values()->all();

        $hard = $r['hardest']->map(fn ($p) => [
            $p->card->word, $p->card->translation, $p->card->deck->title, $p->lapses, $p->ease_factor,
        ])->all();

        return [
            new ArraySheet('Сводка', ['Показатель', 'Значение'], $summary),
            new ArraySheet('По дням', ['Дата', 'Повторений', 'Правильно', 'Ошибок'], $byDay),
            new ArraySheet('Трудные слова', ['Слово', 'Перевод', 'Набор', 'Сколько раз забыто', 'Коэффициент лёгкости'], $hard),
        ];
    }
}
