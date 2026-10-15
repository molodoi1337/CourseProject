<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Deck;
use App\Models\Language;
use App\Models\User;
use App\Support\Format;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Большой англо-русский словарь (около 7800 слов) в виде публичных наборов по уровням.
 * Данные подготовлены скриптом database/tools/prepare_words.py из исходного списка слов:
 * слова очищены, уровень определён по частоте употребления, внутри уровня — от частых к редким.
 */
class VocabularySeeder extends Seeder
{
    /** Наибольшее число слов в одном наборе. */
    public const DECK_SIZE = 200;

    public const CATEGORY = 'Общая лексика';

    public function run(): void
    {
        $words = json_decode(file_get_contents(__DIR__.'/data/english-words.json'), true, flags: JSON_THROW_ON_ERROR);

        $admin = User::where('email', 'admin@lexicon.test')->firstOrFail();
        $languageId = Language::where('code', 'en')->value('id');
        $categoryId = Category::firstOrCreate(['name' => self::CATEGORY])->id;
        $publishedAt = now()->subDays(90);
        $firstA1Deck = null;

        foreach (collect($words)->groupBy('level') as $level => $levelWords) {
            // Слова уровня делятся на части поровну (не более DECK_SIZE слов), чтобы не было «обрубков»
            $partsCount = (int) ceil($levelWords->count() / self::DECK_SIZE);
            $parts = $levelWords->chunk((int) ceil($levelWords->count() / $partsCount))->values();

            foreach ($parts as $index => $part) {
                $number = $index + 1;
                $deck = $admin->decks()->updateOrCreate(
                    ['title' => "Английский {$level}: общая лексика, часть {$number} из {$parts->count()}"],
                    [
                        'description' => $part->count().' '.Format::plural($part->count(), 'слово', 'слова', 'слов')." уровня {$level} из общего англо-русского словаря. "
                            .'Слова расположены по убыванию частоты употребления: в первой части уровня — самые частые. '
                            .'Уровень определён автоматически по частоте слова в английских текстах.',
                        'language_id' => $languageId,
                        'category_id' => $categoryId,
                        'level' => $level,
                        'is_public' => true,
                        'published_at' => $publishedAt->copy()->addMinutes($index),
                    ],
                );

                if ($level === 'A1' && $index === 0) {
                    $firstA1Deck = $deck;
                }

                // Повторный запуск сидера не дублирует слова
                if ($deck->cards()->exists()) {
                    continue;
                }

                // Слова добавляются одним запросом на набор — так в 200 раз быстрее, чем по одному
                $now = now();
                DB::table('cards')->insert($part->map(fn (array $word) => [
                    'deck_id' => $deck->id,
                    'word' => $word['word'],
                    'translation' => $word['translation'],
                    'transcription' => $word['transcription'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());

                $admin->studiedDecks()->syncWithoutDetaching([$deck->id]);
            }
        }

        $this->addLearners();

        // Демо-ученик начинает изучать первую часть общей лексики A1
        User::where('email', 'student@lexicon.test')->first()
            ?->studiedDecks()->syncWithoutDetaching([$firstA1Deck->id]);
    }

    /** Популярность наборов: их добавили в изучаемые несколько учеников. */
    private function addLearners(): void
    {
        // Генератор с фиксированным начальным значением: одинаковый результат при каждом запуске.
        // Collection::shuffle() в Laravel 13 не принимает начальное значение (лишний аргумент PHP молча отбрасывает)
        $random = new Randomizer(new Mt19937(7));
        $learnerIds = User::whereHas('role', fn ($q) => $q->where('code', 'learner'))
            ->where('email', '!=', 'student@lexicon.test') // список наборов демо-ученика задаётся явно
            ->orderBy('id')
            ->pluck('id')
            ->all();
        $decks = Deck::whereHas('category', fn ($q) => $q->where('name', self::CATEGORY))->orderBy('id')->get();

        foreach ($decks as $deck) {
            $count = min(count($learnerIds), $random->getInt(0, 6));
            if ($count > 0) {
                $deck->learners()->syncWithoutDetaching(array_slice($random->shuffleArray($learnerIds), 0, $count));
            }
        }
    }
}
