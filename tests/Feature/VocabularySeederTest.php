<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Deck;
use Database\Seeders\DictionarySeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Database\Seeders\VocabularySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Загрузка большого словаря в виде наборов по уровням.
 */
class VocabularySeederTest extends TestCase
{
    use RefreshDatabase;

    private array $words;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DictionarySeeder::class, UserSeeder::class]);
        $this->words = json_decode(file_get_contents(database_path('seeders/data/english-words.json')), true);
    }

    private function vocabularyDecks()
    {
        return Deck::whereHas('category', fn ($q) => $q->where('name', VocabularySeeder::CATEGORY));
    }

    public function test_prepared_dictionary_is_valid(): void
    {
        $this->assertGreaterThan(7000, count($this->words));

        $levels = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'];
        $seen = [];
        foreach ($this->words as $word) {
            $this->assertContains($word['level'], $levels);
            $this->assertNotSame('', trim($word['word']));
            $this->assertNotSame('', trim($word['translation']));
            $this->assertLessThanOrEqual(100, mb_strlen($word['word']));
            $this->assertLessThanOrEqual(255, mb_strlen($word['translation']));
            $this->assertArrayNotHasKey(mb_strtolower($word['word']), $seen, "Повтор слова {$word['word']}");
            $seen[mb_strtolower($word['word'])] = true;
        }
    }

    public function test_all_words_are_loaded_into_public_decks_by_level(): void
    {
        $this->seed(VocabularySeeder::class);

        $this->assertSame(count($this->words), Card::count());

        foreach ($this->vocabularyDecks()->withCount('cards')->get() as $deck) {
            $this->assertTrue($deck->is_public);
            $this->assertNotNull($deck->level);
            $this->assertLessThanOrEqual(VocabularySeeder::DECK_SIZE, $deck->cards_count);
            $this->assertStringContainsString($deck->level->value, $deck->title);
        }

        // Количество наборов каждого уровня: слова уровня, разбитые по DECK_SIZE
        $perLevel = array_count_values(array_column($this->words, 'level'));
        foreach ($perLevel as $level => $count) {
            $this->assertSame(
                (int) ceil($count / VocabularySeeder::DECK_SIZE),
                $this->vocabularyDecks()->where('level', $level)->count(),
            );
        }
    }

    public function test_seeder_can_be_run_twice_without_duplicates(): void
    {
        $this->seed(VocabularySeeder::class);
        $decks = $this->vocabularyDecks()->count();

        $this->seed(VocabularySeeder::class);

        $this->assertSame($decks, $this->vocabularyDecks()->count());
        $this->assertSame(count($this->words), Card::count());
    }

    public function test_catalog_filters_vocabulary_decks_by_level(): void
    {
        $this->seed(VocabularySeeder::class);

        $this->get(route('catalog.index', ['levels' => ['C2']]))
            ->assertOk()
            ->assertSee('Английский C2: общая лексика, часть 1 из')
            ->assertDontSee('Английский A1: общая лексика');
    }
}
