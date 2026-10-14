<?php

namespace Database\Seeders;

use App\Enums\Rating;
use App\Models\CardProgress;
use App\Models\User;
use App\Services\Srs\ReviewService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * История тренировок демо-ученика за последние 30 дней, чтобы статистика
 * и графики не были пустыми. Тренировки моделируются через настоящий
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

        $today = Carbon::today();
        $next = 0;
        for ($daysAgo = 30; $daysAgo >= 1; $daysAgo--) {
            if (mt_rand(1, 100) <= 20) {
                continue; // в некоторые дни пользователь не занимался
            }

            $time = $today->copy()->subDays($daysAgo)->setTime(mt_rand(8, 21), mt_rand(0, 59));
            Carbon::setTestNow($time);

            // Повторяем карточки, срок которых наступил
            $due = CardProgress::where('user_id', $student->id)->where('due_at', '<=', $time)->with('card')->get();
            foreach ($due as $progress) {
                $reviews->review($student, $progress->card, $this->randomRating(), $time->addSeconds(mt_rand(5, 40)));
            }

            // Изучаем несколько новых слов
            for ($i = 0, $n = mt_rand(3, 6); $i < $n && $next < $cards->count(); $i++) {
                $reviews->review($student, $cards[$next++], $this->randomRating(), $time->addSeconds(mt_rand(5, 40)));
            }
        }

        Carbon::setTestNow();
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
