<?php

namespace Tests\Feature;

use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SucursalesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Las migraciones crean una sucursal principal; aquí cada prueba arma las suyas.
        Sucursal::query()->delete();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));

        return $user;
    }

    private function sucursal(array $datos = []): Sucursal
    {
        static $n = 0;
        $n++;

        return Sucursal::create($datos + ['name' => "Sede $n", 'code' => "sede-$n", 'active' => true]);
    }

    public function test_requires_permission(): void
    {
        $this->actingAs(User::factory()->create())->get('/sucursales')->assertForbidden();
    }

    public function test_view_only_user_does_not_see_actions(): void
    {
        Permission::findOrCreate('users.view', 'web');
        $user = User::factory()->create();
        $user->givePermissionTo('users.view');
        $this->sucursal(['name' => 'Sede Visible']);

        $this->actingAs($user)
            ->get('/sucursales')
            ->assertOk()
            ->assertSee('Sede Visible')
            ->assertDontSee('data-su-abrir', false)
            ->assertDontSee('suModal', false);
    }

    public function test_saving_shows_a_confirmation(): void
    {
        $this->actingAs($this->admin())
            ->followingRedirects()
            ->post('/sucursales', ['name' => 'Sede Norte', 'active' => 1])
            ->assertOk()
            ->assertSee('Sucursal Sede Norte creada.');
    }

    public function test_code_is_derived_from_the_name_when_empty(): void
    {
        $this->actingAs($this->admin())->post('/sucursales', ['name' => '  Sede   Peñón ', 'code' => '', 'active' => 1]);

        $this->assertDatabaseHas('sucursales', ['name' => 'Sede Peñón', 'code' => 'sede-penon']);
    }

    public function test_unchecked_switch_creates_an_inactive_branch(): void
    {
        $this->sucursal();

        $this->actingAs($this->admin())->post('/sucursales', ['name' => 'Sede Apagada']);

        $this->assertFalse(Sucursal::where('name', 'Sede Apagada')->first()->active);
    }

    public function test_duplicate_code_reopens_the_form_with_the_message(): void
    {
        $this->sucursal(['code' => 'centro']);

        $this->actingAs($this->admin())
            ->from('/sucursales')
            ->followingRedirects()
            ->post('/sucursales', ['name' => 'Otra', 'code' => 'CENTRO', '_modal' => 'crear', 'active' => 1])
            ->assertSee('Ya existe una sucursal con ese código.')
            ->assertSee("abrir('crear'", false);
    }

    public function test_last_active_branch_cannot_be_deactivated(): void
    {
        $sucursal = $this->sucursal(['code' => 'unica']);

        $this->actingAs($this->admin())
            ->put('/sucursales/' . $sucursal->id, ['name' => $sucursal->name, 'code' => 'unica'])
            ->assertSessionHasErrors('active');

        $this->assertTrue($sucursal->fresh()->active);
    }

    public function test_branch_can_be_deactivated_when_another_is_active(): void
    {
        $this->sucursal();
        $sucursal = $this->sucursal(['code' => 'segunda']);

        $this->actingAs($this->admin())
            ->put('/sucursales/' . $sucursal->id, ['name' => $sucursal->name, 'code' => 'segunda'])
            ->assertSessionHasNoErrors();

        $this->assertFalse($sucursal->fresh()->active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'branches.updated']);
    }

    public function test_branch_with_users_cannot_be_deleted_and_says_why(): void
    {
        $this->sucursal();
        $sucursal = $this->sucursal();
        User::factory()->create(['sucursal_id' => $sucursal->id]);

        $this->actingAs($this->admin())
            ->followingRedirects()
            ->delete('/sucursales/' . $sucursal->id)
            ->assertSee('todavía tiene usuarios asignados');

        $this->assertDatabaseHas('sucursales', ['id' => $sucursal->id]);
    }

    public function test_last_active_branch_cannot_be_deleted(): void
    {
        $sucursal = $this->sucursal();

        $this->actingAs($this->admin())
            ->delete('/sucursales/' . $sucursal->id)
            ->assertSessionHasErrors('sucursal');

        $this->assertDatabaseHas('sucursales', ['id' => $sucursal->id]);
    }

    public function test_empty_branch_can_be_deleted(): void
    {
        $this->sucursal();
        $sucursal = $this->sucursal();

        $this->actingAs($this->admin())->delete('/sucursales/' . $sucursal->id)->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sucursales', ['id' => $sucursal->id]);
    }

    public function test_create_and_edit_addresses_open_the_modal(): void
    {
        $sucursal = $this->sucursal();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/sucursales/create')->assertRedirect('/sucursales?nueva=1');
        $this->actingAs($admin)->get('/sucursales/' . $sucursal->id . '/edit')->assertRedirect('/sucursales?editar=' . $sucursal->id);
    }

    public function test_user_of_an_inactive_branch_can_still_be_edited(): void
    {
        $this->sucursal();
        $inactiva = $this->sucursal(['name' => 'Sede Cerrada', 'active' => false]);
        $usuario = User::factory()->create(['sucursal_id' => $inactiva->id]);

        $this->actingAs($this->admin())
            ->get('/usuarios/' . $usuario->id . '/edit')
            ->assertOk()
            ->assertSee('Sede Cerrada');
    }
}
