<?php

namespace Database\Seeders;

use App\Enums\Rating;
use App\Models\CardProgress;
use App\Models\Role;
use App\Models\User;
use App\Services\Srs\ReviewService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * История тренировок за последние 30 дней, чтобы статистика и графики не были пустыми:
 * подробная — у демо-ученика, короткая — у нескольких других учеников (для панели
 * администратора и сводного отчёта). Тренировки моделируются через настоящий
 * модуль ReviewService, поэтому все интервалы рассчитаны по алгоритму SM-2.
 */
class DemoProgressSeeder extends Seeder
{
    public function run(ReviewService $reviews): void
    {
        $student = User::where('email', 'student@lexicon.test')->first();
        if ($student === null || $student->reviews()->exists()) {
            return;
        }

        mt_srand(2026); // одинаковый результат при каждом запуске

        $cards = $student->studiedDecks()
            ->whereIn('title', ['Английский: базовые слова', 'Английский для путешествий'])
            ->orderBy('decks.id')
            ->with(['cards' => fn ($q) => $q->orderBy('id')])
            ->get()
            ->flatMap->cards
            ->values();
        $this->simulate($reviews, $student, $cards, days: 30, skipChance: 20, newPerDay: [3, 6], trainedYesterday: true);

        // Остальные ученики занимаются реже и меньше
        $learners = User::where('role_id', Role::idByCode(Role::LEARNER))
            ->whereKeyNot($student->id)
            ->where('is_blocked', false)
            ->whereHas('studiedDecks')
            ->orderBy('id')
            ->take(6)
            ->get();
        foreach ($learners as $learner) {
            // Тренировки начинаются не раньше дня после регистрации
            $days = min(mt_rand(10, 30), (int) $learner->created_at->diffInDays(Carbon::today()));
            $deck = $learner->studiedDecks()->orderBy('decks.id')->first();
            $this->simulate($reviews, $learner, $deck->cards()->orderBy('id')->get(), $days, skipChance: 55, newPerDay: [2, 4]);
        }
    }

    /**
     * Тренировки пользователя за последние $days дней: каждый день он повторяет слова,
     * срок которых наступил, и учит несколько новых. $skipChance — вероятность
     * пропустить день (в процентах), $newPerDay — наименьшее и наибольшее число новых слов,
     * $trainedYesterday — вчерашний день не пропускается (на главной видна серия дней подряд).
     *
     * @param  array{int, int}  $newPerDay
     */
    private function simulate(ReviewService $reviews, User $user, Collection $cards, int $days, int $skipChance, array $newPerDay, bool $trainedYesterday = false): void
    {
        $today = Carbon::today();
        $next = 0;
        for ($daysAgo = $days; $daysAgo >= 1; $daysAgo--) {
            // Случайное число берётся и для вчерашнего дня, чтобы не сдвигать остальную историю
            $skip = mt_rand(1, 100) <= $skipChance;
            if ($skip && ! ($trainedYesterday && $daysAgo === 1)) {
                continue; // в некоторые дни пользователь не занимался
            }

            $time = $today->copy()->subDays($daysAgo)->setTime(mt_rand(8, 21), mt_rand(0, 59));
            Carbon::setTestNow($time);

            // Повторяем карточки, срок которых наступил. Порядок задан явно: без ORDER BY СУБД может
            // вернуть строки по-разному, и оценки достались бы другим карточкам
            $due = CardProgress::where('user_id', $user->id)->where('due_at', '<=', $time)
                ->orderBy('due_at')->orderBy('id')->with('card')->get();
            foreach ($due as $progress) {
                $reviews->review($user, $progress->card, $this->randomRating(), $time->addSeconds(mt_rand(5, 40)));
            }

            // Изучаем несколько новых слов
            for ($i = 0, $n = mt_rand(...$newPerDay); $i < $n && $next < $cards->count(); $i++) {
                $reviews->review($user, $cards[$next++], $this->randomRating(), $time->addSeconds(mt_rand(5, 40)));
            }
        }

        // Возвращаем настоящее время, иначе Carbon::today() у следующего пользователя вернёт день тренировки
        Carbon::setTestNow();

        // Последнее посещение не может быть раньше последней тренировки
        $lastReview = $user->reviews()->max('reviewed_at');
        if ($lastReview !== null && ($user->last_active_at === null || $user->last_active_at->lt($lastReview))) {
            $user->forceFill(['last_active_at' => $lastReview])->save();
        }
    }

    private function randomRating(): Rating
    {
        $r = mt_rand(1, 100);

        return match (true) {
            $r <= 12 => Rating::Again,
            $r <= 27 => Rating::Hard,
            $r <= 85 => Rating::Good,
            default => Rating::Easy,
        };
    }
}
