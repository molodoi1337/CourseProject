<?php

namespace App\Services;

use App\Enums\CardStatus;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Подготовка данных для отчётов (PDF и XLSX).
 */
class ReportService
{
    public function __construct(private StatsService $stats) {}

    /** Отчёт о личном прогрессе ученика за период. */
    public function progress(User $user, CarbonInterface $from, CarbonInterface $to): array
    {
        return [
            'user' => $user,
            'from' => $from,
            'to' => $to,
            'summary' => $this->stats->summary($user, $from, $to),
            'statuses' => $this->stats->statusCounts($user),
            'byDay' => $this->stats->reviewsByDay($user, $from, $to),
            'hardest' => $this->stats->hardestWords($user),
            'generatedAt' => now(),
        ];
    }

    /**
     * Сводный отчёт по пользователям за период (для администратора).
     *
     * @return Collection<int, array>
     */
    public function users(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return User::query()
            ->with('role')
            ->withCount([
                'decks',
                'progress as learned_count' => fn ($q) => $q->where('interval_days', '>=', CardStatus::LEARNED_INTERVAL),
                'reviews as reviews_count' => fn ($q) => $q->whereBetween('reviewed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]),
            ])
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => [
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role->name,
                'state' => $u->is_blocked ? 'Заблокирован' : 'Активен',
                'registered' => $u->created_at?->format('d.m.Y'),
                'decks' => $u->decks_count,
                'learned' => $u->learned_count,
                'reviews' => $u->reviews_count,
                'last_active' => $u->last_active_at?->format('d.m.Y H:i') ?? '—',
            ]);
    }

    public const USER_HEADINGS = [
        'Имя', 'Электронная почта', 'Роль', 'Состояние', 'Дата регистрации',
        'Своих наборов', 'Выучено слов', 'Повторений за период', 'Последняя активность',
    ];
}
