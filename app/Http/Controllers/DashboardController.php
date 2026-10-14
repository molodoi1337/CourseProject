<?php

namespace App\Http\Controllers;

use App\Models\Deck;
use App\Services\StatsService;
use App\Services\StudyQueueService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Главная страница ученика: что повторить сегодня и краткая статистика.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, StudyQueueService $queue, StatsService $stats): View
    {
        $user = $request->user();

        $decks = Deck::query()
            ->whereHas('learners', fn ($q) => $q->whereKey($user->id))
            ->with('language')
            ->withCount(['cards', 'cards as due_count' => fn ($q) => $q->whereHas(
                'progress', fn ($p) => $p->where('user_id', $user->id)->where('due_at', '<=', now())
            )])
            ->orderByDesc('due_count')
            ->limit(6)
            ->get();

        return view('dashboard', [
            'user' => $user,
            'due' => $queue->dueCount($user),
            'new' => $queue->newCount($user),
            'statuses' => $stats->statusCounts($user),
            'streak' => $stats->streak($user),
            'today' => $stats->summary($user, today(), today()),
            'decks' => $decks,
        ]);
    }
}
