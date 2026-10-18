# ПРИЛОЖЕНИЕ Г

(справочное)

## Листинги тестов

Листинг Г.1 — Модульные тесты алгоритма SM-2 (tests/Unit/Sm2SchedulerTest.php)

```php
<?php

namespace Tests\Unit;

use App\Enums\Rating;
use App\Services\Srs\CardState;
use App\Services\Srs\Sm2Scheduler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Модульные тесты алгоритма SM-2 (тестирование методом «белого ящика»).
 */
class Sm2SchedulerTest extends TestCase
{
    private Sm2Scheduler $scheduler;

    protected function setUp(): void
    {
        $this->scheduler = new Sm2Scheduler;
    }

    public function test_first_successful_review_gives_one_day_interval(): void
    {
        $state = $this->scheduler->schedule(CardState::initial(), Rating::Good);

        $this->assertSame(1, $state->repetitions);
        $this->assertSame(1, $state->intervalDays);
        $this->assertSame(2.5, $state->easeFactor);
    }

    public function test_second_successful_review_gives_six_days_interval(): void
    {
        $state = $this->scheduler->schedule(new CardState(1, 1, 2.5), Rating::Good);

        $this->assertSame(2, $state->repetitions);
        $this->assertSame(6, $state->intervalDays);
    }

    public function test_next_intervals_are_multiplied_by_ease_factor(): void
    {
        $state = $this->scheduler->schedule(new CardState(2, 6, 2.5), Rating::Good);

        $this->assertSame(3, $state->repetitions);
        $this->assertSame(15, $state->intervalDays); // 6 · 2,5 = 15
    }

    public function test_interval_is_rounded_up(): void
    {
        $state = $this->scheduler->schedule(new CardState(2, 6, 2.36), Rating::Good);

        $this->assertSame(15, $state->intervalDays); // 6 · 2,36 = 14,16 → 15
    }

    public function test_interval_uses_updated_ease_factor(): void
    {
        // «Легко» сначала увеличивает коэффициент до 2,6, и на него умножается интервал: 6 · 2,6 = 15,6 → 16.
        // С прежним коэффициентом 2,5 получилось бы 15 (ошибку не замечали тесты с оценкой «Хорошо»)
        $state = $this->scheduler->schedule(new CardState(2, 6, 2.5), Rating::Easy);

        $this->assertSame(2.6, $state->easeFactor);
        $this->assertSame(16, $state->intervalDays);
    }

    public function test_floating_point_error_does_not_add_extra_day(): void
    {
        // В двоичной арифметике 75 · 1,36 = 102,00000000000001, и округление вверх дало бы 103
        $state = $this->scheduler->schedule(new CardState(3, 75, 1.36), Rating::Good);

        $this->assertSame(102, $state->intervalDays);
    }

    public function test_again_resets_repetitions_and_keeps_ease_factor(): void
    {
        $state = $this->scheduler->schedule(new CardState(4, 40, 2.2), Rating::Again);

        $this->assertSame(0, $state->repetitions);
        $this->assertSame(1, $state->intervalDays);
        $this->assertSame(2.2, $state->easeFactor);
    }

    public function test_review_after_lapse_starts_from_first_interval(): void
    {
        $lapsed = $this->scheduler->schedule(new CardState(4, 40, 2.2), Rating::Again);
        $state = $this->scheduler->schedule($lapsed, Rating::Good);

        $this->assertSame(1, $state->repetitions);
        $this->assertSame(1, $state->intervalDays);
    }

    #[DataProvider('easeFactorProvider')]
    public function test_ease_factor_changes_by_formula(Rating $rating, float $expected): void
    {
        $state = $this->scheduler->schedule(new CardState(2, 6, 2.5), $rating);

        $this->assertSame($expected, $state->easeFactor);
    }

    public static function easeFactorProvider(): array
    {
        return [
            'Легко (q = 5): +0,10' => [Rating::Easy, 2.6],
            'Хорошо (q = 4): без изменений' => [Rating::Good, 2.5],
            'Трудно (q = 3): −0,14' => [Rating::Hard, 2.36],
        ];
    }

    public function test_ease_factor_never_drops_below_minimum(): void
    {
        $state = $this->scheduler->schedule(new CardState(5, 30, 1.35), Rating::Hard);

        $this->assertSame(Sm2Scheduler::MIN_EASE_FACTOR, $state->easeFactor);
    }

    public function test_scheduler_does_not_modify_input_state(): void
    {
        $input = new CardState(2, 6, 2.5);
        $this->scheduler->schedule($input, Rating::Easy);

        $this->assertSame(2, $input->repetitions);
        $this->assertSame(6, $input->intervalDays);
        $this->assertSame(2.5, $input->easeFactor);
    }
}
```

Листинг Г.2 — Модульные тесты функций форматирования (tests/Unit/FormatTest.php)

```php
<?php

namespace Tests\Unit;

use App\Support\Format;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Модульные тесты форматирования: склонение слов после чисел и запись интервалов.
 */
class FormatTest extends TestCase
{
    #[DataProvider('pluralProvider')]
    public function test_plural_follows_russian_rules(int $number, string $expected): void
    {
        $this->assertSame($expected, Format::plural($number, 'слово', 'слова', 'слов'));
    }

    public static function pluralProvider(): array
    {
        // Классы эквивалентности по последней цифре и граничные значения 11–14
        return [
            '0 слов' => [0, 'слов'],
            '1 слово' => [1, 'слово'],
            '2 слова' => [2, 'слова'],
            '4 слова' => [4, 'слова'],
            '5 слов' => [5, 'слов'],
            '6 слов (ошибка была здесь)' => [6, 'слов'],
            '11 слов' => [11, 'слов'],
            '12 слов' => [12, 'слов'],
            '14 слов' => [14, 'слов'],
            '15 слов' => [15, 'слов'],
            '21 слово' => [21, 'слово'],
            '22 слова' => [22, 'слова'],
            '111 слов' => [111, 'слов'],
            '193 слова' => [193, 'слова'],
        ];
    }

    #[DataProvider('intervalProvider')]
    public function test_interval_is_shown_in_days_months_or_years(int $days, string $expected): void
    {
        $this->assertSame($expected, Format::interval($days));
    }

    public static function intervalProvider(): array
    {
        return [
            '1 день' => [1, '1 дн.'],
            '36 дней' => [36, '36 дн.'],
            '38 дней' => [38, '38 дн.'],
            '59 дней — последний в днях' => [59, '59 дн.'],
            '60 дней — первый в месяцах' => [60, '2 мес.'],
            '95 дней' => [95, '3,2 мес.'],
            '364 дня' => [364, '12,1 мес.'],
            '365 дней' => [365, '1 г.'],
            '548 дней' => [548, '1,5 г.'],
        ];
    }

    public function test_hard_and_good_intervals_look_different(): void
    {
        // Слово с интервалом 15 дней и коэффициентом 2,46: «Трудно» — 15 · 2,32 → 35 дней,
        // «Хорошо» — 15 · 2,46 → 37 дней; раньше обе кнопки показывали «1,2 мес.»
        $this->assertNotSame(Format::interval(35), Format::interval(37));
    }
}
```

Листинг Г.3 — Интеграционные тесты тренировки (tests/Feature/StudyTest.php)

```php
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

    public function test_study_page_shows_cards_and_demo_works_for_guest(): void
    {
        // Без явной сортировки СУБД может вернуть слова в порядке индекса (по алфавиту),
        // а в очередь попадают новые слова с наименьшими id
        $word = $this->deck->cards()->orderBy('id')->first()->word;

        $this->actingAs($this->user)->get(route('study'))->assertOk()->assertSee($word, false);
        $this->post('/logout');
        $this->get(route('catalog.demo', $this->deck))->assertOk()->assertSee('ознакомительный режим');
    }
}
```

Листинг Г.4 — Интеграционные тесты прав доступа (tests/Feature/AccessControlTest.php)

```php
<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Разграничение прав доступа: гость, ученик, администратор.
 */
class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RoleSeeder::class;

    #[DataProvider('guestPublicPages')]
    public function test_guest_can_open_public_pages(string $url): void
    {
        Deck::factory()->published()->has(Card::factory()->count(3))->create();

        $this->get($url)->assertOk();
    }

    public static function guestPublicPages(): array
    {
        return [
            'главная' => ['/'],
            'каталог' => ['/catalog'],
            'набор в каталоге' => ['/catalog/1'],
            'пробная тренировка' => ['/catalog/1/demo'],
            'вход' => ['/login'],
            'регистрация' => ['/register'],
        ];
    }

    #[DataProvider('protectedPages')]
    public function test_guest_is_redirected_to_login(string $url): void
    {
        $this->get($url)->assertRedirect(route('login'));
    }

    public static function protectedPages(): array
    {
        return [
            'кабинет' => ['/dashboard'],
            'мои наборы' => ['/decks'],
            'тренировка' => ['/study'],
            'статистика' => ['/stats'],
            'профиль' => ['/profile'],
            'панель администратора' => ['/admin'],
            'пользователи' => ['/admin/users'],
        ];
    }

    #[DataProvider('adminPages')]
    public function test_learner_cannot_open_admin_pages(string $url): void
    {
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    }

    #[DataProvider('adminPages')]
    public function test_admin_can_open_admin_pages(string $url): void
    {
        $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
    }

    public static function adminPages(): array
    {
        return [
            'панель' => ['/admin'],
            'пользователи' => ['/admin/users'],
            'публичные наборы' => ['/admin/decks'],
            'языки' => ['/admin/languages'],
            'категории' => ['/admin/categories'],
        ];
    }

    public function test_learner_cannot_edit_or_delete_another_users_deck(): void
    {
        $deck = Deck::factory()->published()->create();
        $card = Card::factory()->for($deck)->create();
        $learner = User::factory()->create();

        $this->actingAs($learner)->get(route('decks.edit', $deck))->assertForbidden();
        $this->actingAs($learner)->put(route('decks.update', $deck), ['title' => 'Взлом', 'language_id' => $deck->language_id])->assertForbidden();
        $this->actingAs($learner)->delete(route('decks.destroy', $deck))->assertForbidden();
        $this->actingAs($learner)->post(route('decks.cards.store', $deck), ['word' => 'x', 'translation' => 'y'])->assertForbidden();
        $this->actingAs($learner)->delete(route('cards.destroy', $card))->assertForbidden();

        $this->assertModelExists($deck);
        $this->assertModelExists($card);
    }

    public function test_private_deck_is_hidden_from_other_users(): void
    {
        $deck = Deck::factory()->create(['is_public' => false]);

        $this->get(route('catalog.show', $deck))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('decks.show', $deck))->assertForbidden();
        $this->actingAs(User::factory()->create())->post(route('decks.study.add', $deck))->assertForbidden();
        $this->actingAs($deck->owner)->get(route('decks.show', $deck))->assertOk();
    }

    public function test_admin_can_delete_any_deck_but_cannot_edit_it(): void
    {
        $deck = Deck::factory()->published()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('decks.edit', $deck))->assertForbidden();
        $this->actingAs($admin)->delete(route('decks.destroy', $deck))->assertRedirect();

        $this->assertModelMissing($deck);
    }

    public function test_sidebar_shows_admin_section_only_for_admin(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertDontSee('Администрирование');
        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertSee('Администрирование');
    }
}
```
