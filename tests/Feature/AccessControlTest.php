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
            'тренировка без регистрации' => ['/catalog/1/study'],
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
