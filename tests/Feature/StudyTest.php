<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\CardProgress;
use App\Models\Deck;
use App\Models\User;
use App\Services\StudyQueueService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Тренировка: очередь карточек и сохранение ответов.
 */
class StudyTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RoleSeeder::class;

    private User $user;

    private Deck $deck;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['daily_new_limit' => 3]);
        $this->deck = Deck::factory()->published()->has(Card::factory()->count(5))->create();
        $this->user->studiedDecks()->attach($this->deck);
    }

    public function test_queue_respects_daily_new_cards_limit(): void
    {
        $queue = app(StudyQueueService::class)->queue($this->user);

        $this->assertCount(3, $queue);
    }

    public function test_queue_contains_due_cards_before_new_ones(): void
    {
        [$due, $future] = $this->deck->cards->take(2)->all();
        CardProgress::forceCreate(['user_id' => $this->user->id, 'card_id' => $due->id, 'interval_days' => 3, 'due_at' => now()->subDay(), 'created_at' => now()->subDays(5)]);
        CardProgress::forceCreate(['user_id' => $this->user->id, 'card_id' => $future->id, 'interval_days' => 3, 'due_at' => now()->addDays(2), 'created_at' => now()->subDays(5)]);

        $queue = app(StudyQueueService::class)->queue($this->user);

        $this->assertSame($due->id, $queue->first()->id);       // первой идёт просроченная карточка
        $this->assertNotContains($future->id, $queue->pluck('id')); // карточка с будущей датой не показывается
        $this->assertCount(1 + 3, $queue);                        // 1 к повторению + 3 новых
    }

    public function test_review_saves_progress_and_log(): void
    {
        $card = $this->deck->cards->first();

        $this->actingAs($this->user)
            ->postJson(route('study.review', $card), ['rating' => 3])
            ->assertOk()
            ->assertJsonPath('interval_days', 1)
            ->assertJsonStructure(['interval_days', 'due', 'intervals' => [1, 2, 3, 4]]);

        $progress = CardProgress::where('user_id', $this->user->id)->where('card_id', $card->id)->first();
        $this->assertSame(1, $progress->repetitions);
        $this->assertSame(1, $progress->interval_days);
        $this->assertTrue($progress->due_at->isSameDay(now()->addDay()));
        $this->assertDatabaseHas('reviews', ['user_id' => $this->user->id, 'card_id' => $card->id, 'rating' => 3, 'interval_after' => 1]);
    }

    public function test_sequence_of_good_answers_follows_sm2_intervals(): void
    {
        $card = $this->deck->cards->first();

        foreach ([1, 6, 15, 38] as $expected) {
            $this->actingAs($this->user)->postJson(route('study.review', $card), ['rating' => 3])
                ->assertJsonPath('interval_days', $expected);
        }
    }

    public function test_again_resets_interval_and_counts_lapse(): void
    {
        $card = $this->deck->cards->first();
        CardProgress::create(['user_id' => $this->user->id, 'card_id' => $card->id, 'repetitions' => 3, 'interval_days' => 15, 'due_at' => now()]);

        $this->actingAs($this->user)->postJson(route('study.review', $card), ['rating' => 1])
            ->assertJsonPath('interval_days', 1);

        $progress = CardProgress::firstWhere('card_id', $card->id);
        $this->assertSame(0, $progress->repetitions);
        $this->assertSame(1, $progress->lapses);
    }

    public function test_invalid_rating_is_rejected(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('study.review', $this->deck->cards->first()), ['rating' => 7])
            ->assertUnprocessable();
    }

    public function test_cannot_review_card_from_deck_not_studied(): void
    {
        $foreign = Card::factory()->create();

        $this->actingAs($this->user)->postJson(route('study.review', $foreign), ['rating' => 3])->assertForbidden();
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_study_page_shows_cards(): void
    {
        // Без явной сортировки СУБД может вернуть слова в порядке индекса (по алфавиту),
        // а в очередь попадают новые слова с наименьшими id
        $word = $this->deck->cards()->orderBy('id')->first()->word;

        $this->actingAs($this->user)->get(route('study'))->assertOk()->assertSee($word, false);
    }

    /** Дневной лимит исчерпан в одном наборе — другой набор сообщает причину и даёт учить ещё. */
    public function test_limit_reached_explains_reason_and_allows_more_words(): void
    {
        $queue = app(StudyQueueService::class);
        foreach ($queue->queue($this->user) as $card) {
            $this->actingAs($this->user)->postJson(route('study.review', $card), ['rating' => 3]);
        }
        $other = Deck::factory()->published()->has(Card::factory()->count(4))->create();
        $this->user->studiedDecks()->attach($other);

        $this->actingAs($this->user)->get(route('study', $other))
            ->assertOk()
            ->assertSee('сегодня вы начали учить 3 слова при дневном лимите 3')
            ->assertSee('ждут ещё 4 новых слова')
            ->assertSee('Учить ещё 10 слов');

        $this->assertCount(4, $queue->queue($this->user, $other, StudyQueueService::EXTRA_NEW));
        // Другое значение в адресе не снимает лимит
        $this->actingAs($this->user)->get(route('study', ['deck' => $other, 'extra' => 1000]))->assertSee('Учить ещё 10 слов');
    }

    public function test_finished_deck_is_not_reported_as_limit(): void
    {
        foreach ($this->deck->cards as $card) {
            CardProgress::forceCreate(['user_id' => $this->user->id, 'card_id' => $card->id, 'interval_days' => 3, 'due_at' => now()->addDays(3), 'created_at' => now()->subDays(5)]);
        }

        $this->actingAs($this->user)->get(route('study', $this->deck))
            ->assertSee('Все слова этого набора начаты')
            ->assertDontSee('Учить ещё');
    }
}
