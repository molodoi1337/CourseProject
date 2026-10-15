<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Deck;
use App\Models\Language;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Функции администратора.
 */
class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RoleSeeder::class;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_block_and_unblock_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.users.block', $user))->assertRedirect();
        $this->assertTrue($user->fresh()->is_blocked);

        $this->actingAs($this->admin)->patch(route('admin.users.block', $user));
        $this->assertFalse($user->fresh()->is_blocked);
    }

    public function test_admin_can_change_user_role(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->put(route('admin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role_id' => Role::idByCode(Role::ADMIN),
        ])->assertRedirect(route('admin.users.index'));

        $this->assertTrue($user->fresh()->isAdmin());
    }

    public function test_admin_cannot_block_delete_or_demote_himself(): void
    {
        $this->actingAs($this->admin)->patch(route('admin.users.block', $this->admin))->assertSessionHas('error');
        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin))->assertSessionHas('error');
        $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role_id' => Role::idByCode(Role::LEARNER),
        ])->assertSessionHas('error');

        $fresh = $this->admin->fresh();
        $this->assertTrue($fresh->isAdmin());
        $this->assertFalse($fresh->is_blocked);
    }

    public function test_deleting_user_deletes_his_decks(): void
    {
        $user = User::factory()->create();
        $deck = Deck::factory()->for($user, 'owner')->create();

        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $user))->assertRedirect();

        $this->assertModelMissing($user);
        $this->assertModelMissing($deck);
    }

    public function test_users_list_filters(): void
    {
        User::factory()->create(['name' => 'Пётр Активный']);
        User::factory()->blocked()->create(['name' => 'Олег Заблокированный']);

        $this->actingAs($this->admin)->get('/admin/users?state=blocked')
            ->assertSee('Олег Заблокированный')->assertDontSee('Пётр Активный');
        $this->actingAs($this->admin)->get(route('admin.users.index', ['q' => 'Пётр']))
            ->assertSee('Пётр Активный')->assertDontSee('Олег Заблокированный');
        $this->actingAs($this->admin)->get('/admin/users?role='.Role::idByCode(Role::ADMIN))
            ->assertDontSee('Пётр Активный');
    }

    public function test_admin_can_unpublish_deck(): void
    {
        $deck = Deck::factory()->published()->create();

        $this->actingAs($this->admin)->patch(route('admin.decks.unpublish', $deck))->assertRedirect();

        $this->assertFalse($deck->fresh()->is_public);
    }

    public function test_language_crud_and_protection_from_deleting_used_language(): void
    {
        $this->actingAs($this->admin)->post(route('admin.languages.store'), ['code' => 'it', 'name' => 'Итальянский'])->assertRedirect();
        $this->actingAs($this->admin)->post(route('admin.languages.store'), ['code' => 'IT!', 'name' => 'Итальянский'])
            ->assertSessionHasErrors(['code', 'name']);

        $italian = Language::firstWhere('code', 'it');
        Deck::factory()->create(['language_id' => $italian->id]);

        $this->actingAs($this->admin)->delete(route('admin.languages.destroy', $italian))->assertSessionHas('error');
        $this->assertModelExists($italian);
    }

    public function test_deleting_category_keeps_decks(): void
    {
        $category = Category::create(['name' => 'Спорт']);
        $deck = Deck::factory()->create(['category_id' => $category->id]);

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $category))->assertRedirect();

        $this->assertModelMissing($category);
        $this->assertNull($deck->fresh()->category_id);
    }

    public function test_users_report_and_csv_export(): void
    {
        $period = ['from' => today()->subDays(30)->format('Y-m-d'), 'to' => today()->format('Y-m-d')];

        $this->actingAs($this->admin)->get(route('admin.reports.users', ['pdf'] + $period))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->admin)->get(route('admin.reports.users', ['xlsx'] + $period))->assertOk()->assertDownload();
        $this->actingAs($this->admin)->get(route('admin.users.export'))->assertOk()->assertDownload();
    }
}
