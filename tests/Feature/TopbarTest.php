<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TopbarTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['name' => 'Elvis']);
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));

        return $user;
    }

    public function test_shows_screen_title_search_and_real_role(): void
    {
        $this->actingAs($this->admin())
            ->get('/profile')
            ->assertOk()
            ->assertSee('<div class="hp-topbar__titulo">Mi perfil</div>', false)
            ->assertSee('action="' . route('global-search.index') . '"', false)
            ->assertSee('Super admin')
            ->assertDontSee('Centro de operaciones')
            ->assertDontSee('Usuario del sistema');
    }

    public function test_cash_status_follows_the_users_own_register(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/profile')->assertSee('Caja cerrada')->assertSee(url('caja/apertura'), false);

        Caja::create(['user_id' => $admin->id, 'monto_apertura' => 0, 'fecha_apertura' => now('America/Lima'), 'estado' => 'abierta']);

        $this->actingAs($admin)->get('/profile')->assertSee('Caja abierta')->assertDontSee('Caja cerrada');
    }

    public function test_cash_status_is_hidden_for_users_who_do_not_handle_cash(): void
    {
        Permission::findOrCreate('services.view', 'web');
        $user = User::factory()->create();
        $user->givePermissionTo('services.view');

        $this->actingAs($user)->get('/profile')->assertOk()->assertDontSee('hp-caja-chip"', false)->assertDontSee('Caja cerrada');
    }

    public function test_title_with_special_characters_is_not_escaped_twice(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin-codes')
            ->assertSee('<div class="hp-topbar__titulo">Código de Administrador</div>', false);
    }

    public function test_appearance_summary_stays_for_the_theme_script(): void
    {
        $this->actingAs($this->admin())->get('/profile')->assertSee('id="hp-appearance-summary"', false);
    }
}
