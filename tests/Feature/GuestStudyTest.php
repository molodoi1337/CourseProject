<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\CardProgress;
use App\Models\Deck;
use App\Models\User;
use App\Services\GuestProgressService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Обучение без регистрации: прогресс гостя в сессии и его перенос в учётную запись.
 */
class GuestStudyTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RoleSeeder::class;

    private Deck $deck;

    protected function setUp(): void
    {
        parent::setUp();
        $this->deck = Deck::factory()->published()->has(Card::factory()->count(12))->create();
    }

    /** Гость отвечает на карточку набора. */
    private function answer(Card $card, int $rating = 3): void
    {
        $this->postJson(route('catalog.review', $card), ['rating' => $rating])->assertOk();
    }

    public function test_guest_answer_is_kept_in_session_not_in_database(): void
    {
        $card = $this->deck->cards->first();

        $this->postJson(route('catalog.review', $card), ['rating' => 3])
            ->assertOk()
            ->assertJson(['interval_days' => 1]);

        $this->assertDatabaseCount('card_progress', 0);
        $this->assertDatabaseCount('reviews', 0);
        $this->assertSame(1, app(GuestProgressService::class)->wordsCount());
    }

    public function test_guest_progress_uses_sm2_intervals(): void
    {
        $card = $this->deck->cards->first();
        $this->answer($card);
        $this->travel(1)->days();

        // Вторая успешная попытка через день — интервал 6 дней, как у ученика
        $this->postJson(route('catalog.review', $card), ['rating' => 3])->assertJson(['interval_days' => 6]);
    }

    public function test_guest_queue_has_daily_limit_and_skips_cards_not_due(): void
    {
        $cards = $this->deck->cards()->orderBy('id')->get();
        $this->answer($cards[0]);

        $queue = app(GuestProgressService::class)->queue($this->deck);

        // Сегодня уже начато 1 слово из 10, а повторять его ещё рано
        $this->assertCount(GuestProgressService::DAILY_NEW_LIMIT - 1, $queue);
        $this->assertNotContains($cards[0]->id, $queue->pluck('id'));

        $this->travel(1)->days();
        $queue = app(GuestProgressService::class)->queue($this->deck);
        $this->assertSame($cards[0]->id, $queue->first()->id); // на следующий день слово идёт первым
    }

    public function test_guest_sees_reminder_to_save_progress(): void
    {
        $this->get(route('home'))->assertDontSee('без регистрации. Прогресс хранится');

        $this->answer($this->deck->cards->first());

        $this->get(route('catalog.show', $this->deck))
            ->assertSee('Вы учите 1 слово без регистрации')
            ->assertSee('Продолжить');
        $this->get(route('home'))->assertSee('Продолжить обучение');
    }

    public function test_progress_is_moved_to_account_on_registration(): void
    {
        [$first, $second] = $this->deck->cards->take(2)->all();
        $this->answer($first, 1);
        $this->answer($first, 3);
        $this->answer($second, 4);

        $this->post('/register', [
            'name' => 'Анна',
            'email' => 'anna@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('dashboard'))->assertSessionHas('success');

        $user = User::where('email', 'anna@example.com')->first();
        $this->assertTrue($user->isStudying($this->deck));
        $this->assertSame(2, $user->progress()->count());
        $this->assertSame(3, $user->reviews()->count());
        $this->assertEquals(2.6, CardProgress::where('card_id', $second->id)->value('ease_factor')); // «Легко»: 2,5 + 0,1
        $this->assertSame(0, app(GuestProgressService::class)->wordsCount()); // в сессии прогресса больше нет
    }

    public function test_account_progress_wins_on_login(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);
        $card = $this->deck->cards->first();
        CardProgress::forceCreate(['user_id' => $user->id, 'card_id' => $card->id, 'repetitions' => 3, 'interval_days' => 15, 'due_at' => now()->addDays(15)]);

        $this->answer($card, 1);                       // это слово уже есть в учётной записи
        $this->answer($this->deck->cards[1]);          // а это новое

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])->assertSessionHas('success');

        $this->assertSame(15, CardProgress::where('card_id', $card->id)->value('interval_days'));
        $this->assertSame(2, $user->progress()->count());
        $this->assertSame(1, $user->reviews()->count());
    }

    public function test_cards_of_hidden_deck_are_not_moved(): void
    {
        $this->answer($this->deck->cards->first());
        $this->deck->update(['is_public' => false]);

        $user = User::factory()->create(['password' => 'secret123']);
        $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);

        $this->assertSame(0, $user->progress()->count());
        $this->assertFalse($user->isStudying($this->deck));
    }

    public function test_guest_cannot_study_private_deck(): void
    {
        $private = Deck::factory()->has(Card::factory())->create(['is_public' => false]);

        $this->get(route('catalog.study', $private))->assertNotFound();
        $this->postJson(route('catalog.review', $private->cards->first()), ['rating' => 3])->assertNotFound();
        $this->assertSame(0, app(GuestProgressService::class)->wordsCount());
    }

    public function test_logged_in_user_uses_account_training(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('catalog.study', $this->deck))
            ->assertRedirect(route('dashboard'));
    }

    public function test_guest_can_study_more_words_after_daily_limit(): void
    {
        foreach ($this->deck->cards()->orderBy('id')->take(GuestProgressService::DAILY_NEW_LIMIT)->get() as $card) {
            $this->answer($card);
        }

        $this->get(route('catalog.study', $this->deck))
            ->assertSee('при дневном лимите 10')
            ->assertSee('Учить ещё 10 слов');
        $this->assertCount(2, app(GuestProgressService::class)->queue($this->deck, 10)); // в наборе осталось 2 новых слова
    }
}
