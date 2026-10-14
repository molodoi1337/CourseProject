<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\Deck;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Панель администратора: показатели системы и графики активности.
 */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $from = today()->subDays(29);

        $registrations = $this->countByDay(User::query(), 'created_at', $from);
        $reviews = $this->countByDay(Review::query(), 'reviewed_at', $from);
        $activeUsers = Review::where('reviewed_at', '>=', $from)->distinct()->count('user_id');

        return view('admin.dashboard', [
            'counts' => [
                'users' => User::count(),
                'learners' => User::whereHas('role', fn ($q) => $q->where('code', Role::LEARNER))->count(),
                'blocked' => User::where('is_blocked', true)->count(),
                'active' => $activeUsers,
                'decks' => Deck::count(),
                'public' => Deck::where('is_public', true)->count(),
                'cards' => Card::count(),
                'reviews' => array_sum($reviews),
            ],
            'charts' => [
                'labels' => array_map(fn ($d) => Carbon::parse($d)->format('d.m'), array_keys($reviews)),
                'registrations' => array_values($registrations),
                'reviews' => array_values($reviews),
            ],
            'latestUsers' => User::with('role')->latest()->limit(5)->get(),
        ]);
    }

    /** Количество записей по дням за последние 30 дней. */
    private function countByDay($query, string $column, Carbon $from): array
    {
        $rows = $query->where($column, '>=', $from)
            ->selectRaw("DATE({$column}) as day, COUNT(*) as total")
            ->groupBy('day')
            ->pluck('total', 'day');

        $result = [];
        foreach (CarbonPeriod::create($from, today()) as $date) {
            $result[$date->format('Y-m-d')] = (int) ($rows[$date->format('Y-m-d')] ?? 0);
        }

        return $result;
    }
}
