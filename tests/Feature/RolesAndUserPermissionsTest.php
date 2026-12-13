<?php

namespace Tests\Feature;

use App\Models\AdminCode;
use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesAndUserPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (RoleCatalog::currentPermissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
        AdminCode::create(['code' => '1234']);
    }

    private function superAdmin(array $datos = []): User
    {
        $user = User::factory()->create($datos);
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));

        return $user;
    }

    private function gestor(array $permisos = ['users.edit']): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo($permisos);

        return $user;
    }

    private function guardar(User $actor, User $objetivo, array $datos = [])
    {
        return $this->actingAs($actor)
            ->from('/usuarios/permisos?user=' . $objetivo->id)
            ->put('/usuarios/' . $objetivo->id . '/permisos', $datos + ['primary_role' => 'cajero', 'codigo_admin' => '1234']);
    }

    public function test_custom_roles_can_be_assigned_to_a_user(): void
    {
        Role::findOrCreate('cajero-nocturno', 'web');
        $objetivo = User::factory()->create();
        $admin = $this->superAdmin();

        $this->actingAs($admin)
            ->get('/usuarios/permisos?user=' . $objetivo->id)
            ->assertOk()
            ->assertSee('value="cajero-nocturno"', false);

        $this->guardar($admin, $objetivo, ['primary_role' => 'cajero-nocturno'])->assertSessionHas('success');

        $this->assertTrue($objetivo->fresh()->hasRole('cajero-nocturno'));
    }

    public function test_saving_does_not_drop_an_existing_custom_role(): void
    {
        Role::findOrCreate('cajero', 'web');
        Role::findOrCreate('especial', 'web');
        $objetivo = User::factory()->create();
        $objetivo->assignRole('especial');

        $this->guardar($this->superAdmin(), $objetivo, ['extra_roles' => ['especial']])->assertSessionHas('success');

        $this->assertTrue($objetivo->fresh()->hasRole('especial'));
    }

    public function test_cannot_grant_direct_permissions_the_actor_does_not_have(): void
    {
        Role::findOrCreate('cajero', 'web');
        $objetivo = User::factory()->create();

        $this->guardar($this->gestor(), $objetivo, ['direct_permissions' => ['admin_code.view']])
            ->assertSessionHas('error');

        $this->assertFalse($objetivo->fresh()->hasDirectPermission('admin_code.view'));
    }

    public function test_cannot_assign_a_role_with_permissions_the_actor_does_not_have(): void
    {
        Role::findOrCreate('poderoso', 'web')->givePermissionTo('roles.delete');
        $objetivo = User::factory()->create();

        $this->guardar($this->gestor(), $objetivo, ['primary_role' => 'poderoso'])->assertSessionHas('error');

        $this->assertFalse($objetivo->fresh()->hasRole('poderoso'));
    }

    public function test_cannot_change_own_permissions(): void
    {
        Role::findOrCreate('cajero', 'web');
        $gestor = $this->gestor();

        $this->guardar($gestor, $gestor, ['direct_permissions' => ['users.edit']])->assertSessionHas('error');

        $this->assertFalse($gestor->fresh()->hasRole('cajero'));
    }

    public function test_last_super_admin_cannot_lose_the_role(): void
    {
        Role::findOrCreate('cajero', 'web');
        $unico = $this->superAdmin();

        $this->guardar($unico, $unico)->assertSessionHas('error');

        $this->assertTrue($unico->fresh()->hasRole('super-admin'));
    }

    public function test_super_admin_can_lose_the_role_if_another_remains(): void
    {
        Role::findOrCreate('cajero', 'web');
        $uno = $this->superAdmin();
        $dos = $this->superAdmin();

        $this->guardar($uno, $dos)->assertSessionHas('success');

        $this->assertFalse($dos->fresh()->hasRole('super-admin'));
    }

    public function test_wrong_code_shows_the_error_and_keeps_the_selection(): void
    {
        Role::findOrCreate('cajero', 'web');
        $objetivo = User::factory()->create();

        $this->actingAs($this->superAdmin())
            ->from('/usuarios/permisos?user=' . $objetivo->id)
            ->followingRedirects()
            ->put('/usuarios/' . $objetivo->id . '/permisos', ['primary_role' => 'cajero', 'direct_permissions' => ['cash.open'], 'codigo_admin' => 'mal'])
            ->assertSee('Código de administrador incorrecto.')
            ->assertSee('value="cash.open" checked', false);

        $this->assertNull(session()->getOldInput('codigo_admin'));
    }

    public function test_refusal_without_submitted_data_does_not_blank_the_form(): void
    {
        Role::findOrCreate('cajero', 'web');
        Role::findOrCreate('especial', 'web');
        $objetivo = User::factory()->create();
        $objetivo->assignRole(['cajero', 'especial']);
        $objetivo->givePermissionTo('cash.open');

        $this->actingAs($this->superAdmin())
            ->withSession(['error' => 'Algo se rechazó'])
            ->get('/usuarios/permisos?user=' . $objetivo->id)
            ->assertSee('value="especial" class="extra-role-checkbox" checked', false)
            ->assertSee('value="cash.open" checked', false);
    }

    public function test_own_account_is_read_only_without_super_admin(): void
    {
        $gestor = $this->gestor();

        $this->actingAs($gestor)
            ->get('/usuarios/permisos?user=' . $gestor->id)
            ->assertOk()
            ->assertSee('solo otro administrador puede cambiarlos')
            ->assertDontSee('name="codigo_admin"', false);
    }

    public function test_super_admin_can_still_edit_own_account(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)
            ->get('/usuarios/permisos?user=' . $admin->id)
            ->assertSee('name="codigo_admin"', false)
            ->assertViewHas('soloLectura', false);
    }

    public function test_page_shows_account_status_and_what_changed(): void
    {
        Role::findOrCreate('cajero', 'web');
        $objetivo = User::factory()->create();
        $objetivo->forceFill(['two_factor_confirmed_at' => now()])->save();
        $admin = $this->superAdmin();

        $this->guardar($admin, $objetivo, ['direct_permissions' => ['cash.open']])->assertSessionHas('success');

        $this->actingAs($admin)
            ->get('/usuarios/permisos?user=' . $objetivo->id)
            ->assertSee('Con Google Authenticator')
            ->assertSee('Nunca ingresó')
            ->assertSee('Sin rol → Cajero')
            ->assertSee('1 permisos sumados, 0 quitados');
    }

    public function test_unknown_role_in_the_filter_does_not_break_the_page(): void
    {
        $this->actingAs($this->superAdmin())->get('/usuarios/permisos?rol=noexiste')->assertOk();
    }

    public function test_user_form_also_blocks_roles_above_the_actor(): void
    {
        Role::findOrCreate('poderoso', 'web')->givePermissionTo('roles.delete');
        $objetivo = User::factory()->create();
        $gestor = $this->gestor(['users.view', 'users.edit']);

        $this->actingAs($gestor)
            ->get('/usuarios/' . $objetivo->id . '/edit')
            ->assertOk();

        $this->actingAs($gestor)
            ->from('/usuarios/' . $objetivo->id . '/edit')
            ->put('/usuarios/' . $objetivo->id, [
                'name' => 'X',
                'username' => 'xxuser',
                'email' => 'x@cine.test',
                'sucursal_id' => \App\Models\Sucursal::first()->id,
                'role' => 'poderoso',
            ])
            ->assertSessionHas('error');

        $this->assertFalse($objetivo->fresh()->hasRole('poderoso'));
    }

    public function test_roles_page_lists_roles_and_custom_role_can_be_deleted_only_when_empty(): void
    {
        $vacio = Role::findOrCreate('vacio', 'web');
        $conGente = Role::findOrCreate('ocupado', 'web');
        User::factory()->create()->assignRole($conGente);
        $admin = $this->superAdmin();

        $this->actingAs($admin)
            ->get('/roles')
            ->assertOk()
            ->assertSee('Personalizado')
            ->assertSee('data-action="' . route('roles.destroy', $vacio) . '"', false)
            ->assertDontSee('data-action="' . route('roles.destroy', $conGente) . '"', false);

        $this->actingAs($admin)->delete('/roles/' . $vacio->id, ['codigo_admin' => '1234'])->assertSessionHas('success');
        $this->assertDatabaseMissing('roles', ['id' => $vacio->id]);
    }

    public function test_personal_assignment_also_offers_custom_roles(): void
    {
        Role::findOrCreate('personal', 'web');
        $custom = Role::findOrCreate('apoyo', 'web');
        $persona = User::factory()->create();
        $persona->assignRole('personal');
        $personal = Role::findByName('personal', 'web');

        $this->actingAs($this->superAdmin())
            ->put('/roles/' . $personal->id . '/personal-users', ['user_id' => $persona->id, 'roles' => ['apoyo'], 'codigo_admin' => '1234'])
            ->assertSessionHas('success');

        $this->assertTrue($persona->fresh()->hasRole($custom));
        $this->assertTrue($persona->fresh()->hasRole('personal'));
    }
}
