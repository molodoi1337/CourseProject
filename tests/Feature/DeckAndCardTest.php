<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Category;
use App\Models\Deck;
use App\Models\Language;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Наборы и слова: добавление, изменение, удаление, поиск, фильтры и сортировка.
 */
class DeckAndCardTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RoleSeeder::class;

    private User $user;

    private Language $english;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->english = Language::create(['code' => 'en', 'name' => 'Английский']);
    }

    public function test_user_can_create_deck_and_it_is_added_to_studied(): void
    {
        $response = $this->actingAs($this->user)->post('/decks', [
            'title' => 'Мои слова',
            'language_id' => $this->english->id,
            'level' => 'A2',
            'is_public' => '1',
        ]);

        $deck = Deck::firstWhere('title', 'Мои слова');
        $response->assertRedirect(route('decks.show', $deck));
        $this->assertTrue($deck->isOwnedBy($this->user));
        $this->assertTrue($deck->is_public);
        $this->assertNotNull($deck->published_at);
        $this->assertTrue($this->user->isStudying($deck));
    }

    public function test_deck_validation(): void
    {
        $this->actingAs($this->user)->post('/decks', [
            'title' => '',
            'language_id' => 999,
            'level' => 'Z9',
        ])->assertSessionHasErrors(['title', 'language_id', 'level']);

        $this->assertSame(0, Deck::count());
    }

    public function test_unpublishing_deck_clears_publication_date(): void
    {
        $deck = Deck::factory()->published()->for($this->user, 'owner')->create(['language_id' => $this->english->id]);

        $this->actingAs($this->user)->put(route('decks.update', $deck), [
            'title' => $deck->title,
            'language_id' => $this->english->id,
            'is_public' => '0',
        ])->assertRedirect();

        $this->assertFalse($deck->fresh()->is_public);
        $this->assertNull($deck->fresh()->published_at);
    }

    public function test_owner_can_add_update_and_delete_card(): void
    {
        $deck = Deck::factory()->for($this->user, 'owner')->create(['language_id' => $this->english->id]);

        $this->actingAs($this->user)->post(route('decks.cards.store', $deck), [
            'word' => ' cat ',
            'translation' => 'кошка',
            'transcription' => '[kæt]',
            'part_of_speech' => 'noun',
        ])->assertRedirect(route('decks.show', $deck));

        $card = $deck->cards()->first();
        $this->assertSame('cat', $card->word);           // пробелы обрезаны
        $this->assertSame('kæt', $card->transcription);  // квадратные скобки убраны

        $this->actingAs($this->user)->put(route('cards.update', $card), ['word' => 'cat', 'translation' => 'кот'])
            ->assertRedirect(route('decks.show', $deck));
        $this->assertSame('кот', $card->fresh()->translation);

        $this->actingAs($this->user)->delete(route('cards.destroy', $card))->assertRedirect();
        $this->assertModelMissing($card);
    }

    public function test_word_must_be_unique_within_deck(): void
    {
        $deck = Deck::factory()->for($this->user, 'owner')->create();
        Card::factory()->for($deck)->create(['word' => 'dog']);

        $this->actingAs($this->user)->post(route('decks.cards.store', $deck), ['word' => 'dog', 'translation' => 'собака'])
            ->assertSessionHasErrors('word');

        // В другом наборе такое же слово допустимо
        $other = Deck::factory()->for($this->user, 'owner')->create();
        $this->actingAs($this->user)->post(route('decks.cards.store', $other), ['word' => 'dog', 'translation' => 'собака'])
            ->assertSessionHasNoErrors();
    }

    public function test_deleting_deck_deletes_its_cards(): void
    {
        $deck = Deck::factory()->for($this->user, 'owner')->has(Card::factory()->count(3))->create();

        $this->actingAs($this->user)->delete(route('decks.destroy', $deck))->assertRedirect(route('decks.index'));

        $this->assertModelMissing($deck);
        $this->assertSame(0, Card::count());
    }

    public function test_catalog_search_filters_and_sorting(): void
    {
        $german = Language::create(['code' => 'de', 'name' => 'Немецкий']);
        $travel = Category::create(['name' => 'Путешествия']);

        Deck::factory()->published()->create(['title' => 'Английский для путешествий', 'language_id' => $this->english->id, 'level' => 'A2', 'category_id' => $travel->id]);
        Deck::factory()->published()->create(['title' => 'Немецкий для начинающих', 'language_id' => $german->id, 'level' => 'A1']);
        Deck::factory()->create(['title' => 'Закрытый английский', 'language_id' => $this->english->id, 'is_public' => false]);

        $this->get('/catalog')
            ->assertSee('Английский для путешествий')->assertSee('Немецкий для начинающих')
            ->assertDontSee('Закрытый английский');

        $this->get(route('catalog.index', ['q' => 'путешеств']))->assertSee('Английский для путешествий')->assertDontSee('Немецкий для начинающих');
        $this->get("/catalog?language={$german->id}")->assertSee('Немецкий для начинающих')->assertDontSee('Английский для путешествий');
        $this->get('/catalog?levels[]=A2')->assertSee('Английский для путешествий')->assertDontSee('Немецкий для начинающих');
        $this->get("/catalog?category={$travel->id}")->assertSee('Английский для путешествий')->assertDontSee('Немецкий для начинающих');

        $this->get('/catalog?sort=title&dir=asc')->assertSeeInOrder(['Английский для путешествий', 'Немецкий для начинающих']);
        $this->get('/catalog?sort=title&dir=desc')->assertSeeInOrder(['Немецкий для начинающих', 'Английский для путешествий']);

        // Недопустимое поле сортировки игнорируется, а не вызывает ошибку
        $this->get('/catalog?sort=password&dir=asc')->assertOk();
    }

    public function test_user_can_add_public_deck_to_studied_and_remove_it(): void
    {
        $deck = Deck::factory()->published()->create();

        $this->actingAs($this->user)->post(route('decks.study.add', $deck))->assertRedirect();
        $this->assertTrue($this->user->isStudying($deck));

        $this->actingAs($this->user)->delete(route('decks.study.remove', $deck))->assertRedirect(route('decks.index'));
        $this->assertFalse($this->user->isStudying($deck));
    }

    public function test_deck_words_can_be_filtered_by_status(): void
    {
        $deck = Deck::factory()->for($this->user, 'owner')->create();
        $this->user->studiedDecks()->attach($deck);
        $new = Card::factory()->for($deck)->create(['word' => 'newword']);
        $learned = Card::factory()->for($deck)->create(['word' => 'learnedword']);
        $learned->progress()->create(['user_id' => $this->user->id, 'interval_days' => 30, 'repetitions' => 4, 'due_at' => now()->addDays(30)]);

        $this->actingAs($this->user)->get(route('decks.show', [$deck, 'status' => 'new']))
            ->assertSee('newword')->assertDontSee('learnedword');
        $this->actingAs($this->user)->get(route('decks.show', [$deck, 'status' => 'learned']))
            ->assertSee('learnedword')->assertDontSee('newword');
    }
}
