<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Deck;
use App\Models\Language;
use App\Models\User;
use Illuminate\Database\Seeder;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Демонстрационные наборы слов из файла data/decks.php.
 */
class DeckSeeder extends Seeder
{
    public function run(): void
    {
        $decks = require __DIR__.'/data/decks.php';

        foreach ($decks as $i => $data) {
            $owner = User::where('email', $data['owner'])->firstOrFail();

            $deck = $owner->decks()->updateOrCreate(['title' => $data['title']], [
                'description' => $data['description'],
                'language_id' => Language::where('code', $data['language'])->value('id'),
                'category_id' => Category::where('name', $data['category'])->value('id'),
                'level' => $data['level'],
                'is_public' => $data['is_public'],
                'published_at' => $data['is_public'] ? now()->subDays(60 - $i * 5) : null,
            ]);

            foreach ($data['words'] as [$word, $transcription, $translation, $pos, $example, $exampleTranslation]) {
                $deck->cards()->updateOrCreate(['word' => $word], [
                    'transcription' => $transcription,
                    'translation' => $translation,
                    'part_of_speech' => $pos,
                    'example' => $example,
                    'example_translation' => $exampleTranslation,
                ]);
            }

            // Автор всегда изучает свой набор
            $owner->studiedDecks()->syncWithoutDetaching([$deck->id]);
        }

        // Популярность публичных наборов: их добавили в изучаемые случайные ученики
        // (кроме демо-ученика — его список наборов задан явно ниже)
        // Генератор с фиксированным начальным значением даёт одинаковый выбор при каждом запуске
        // (методы коллекций random() и shuffle() используют криптографический генератор без начального значения)
        $random = new Randomizer(new Mt19937(2026));
        $learnerIds = User::whereHas('role', fn ($q) => $q->where('code', 'learner'))
            ->where('email', '!=', 'student@lexicon.test')
            ->orderBy('id')
            ->pluck('id')
            ->all();
        foreach (Deck::published()->orderBy('id')->get() as $deck) {
            $count = $random->getInt(1, min(8, count($learnerIds)));
            $deck->learners()->syncWithoutDetaching(array_slice($random->shuffleArray($learnerIds), 0, $count));
        }

        // Демо-ученик изучает базовый набор и набор для путешествий
        // (первую часть общей лексики A1 ему добавляет VocabularySeeder, который её создаёт)
        $student = User::where('email', 'student@lexicon.test')->first();
        $student->studiedDecks()->syncWithoutDetaching(
            Deck::whereIn('title', ['Английский: базовые слова', 'Английский для путешествий'])->pluck('id')->all()
        );
    }
}
