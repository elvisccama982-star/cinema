<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (RoleCatalog::currentPermissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));

        return $user;
    }

    private function gestorDeRoles(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(['roles.create', 'roles.edit', 'products.view']);

        return $user;
    }

    public function test_form_shows_permissions_in_spanish(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/roles/create')
            ->assertOk()
            ->assertSee('Abrir caja')
            ->assertSee('Ver código admin')
            ->assertDontSee('Cash open');
    }

    public function test_name_is_normalized_when_created(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/roles', ['name' => 'Cajero Nocturno', 'permissions' => ['cash.open']])
            ->assertRedirect('/roles');

        $role = Role::findByName('cajero-nocturno', 'web');
        $this->assertTrue($role->hasPermissionTo('cash.open'));
    }

    public function test_similar_name_is_rejected_as_duplicate(): void
    {
        Role::findOrCreate('cajero-nocturno', 'web');

        $this->actingAs($this->superAdmin())
            ->post('/roles', ['name' => 'Cajero  Nocturno'])
            ->assertSessionHasErrors('name');
    }

    public function test_cannot_grant_permissions_the_actor_does_not_have(): void
    {
        $this->actingAs($this->gestorDeRoles())
            ->post('/roles', ['name' => 'atajo', 'permissions' => ['users.delete']])
            ->assertSessionHasErrors('permissions');

        $this->assertDatabaseMissing('roles', ['name' => 'atajo']);
    }

    public function test_can_grant_own_permissions_and_keep_existing_ones(): void
    {
        $role = Role::findOrCreate('mixto', 'web');
        $role->givePermissionTo('users.delete');

        $this->actingAs($this->gestorDeRoles())
            ->put('/roles/' . $role->id, ['name' => 'mixto', 'permissions' => ['users.delete', 'products.view']])
            ->assertRedirect('/roles');

        $this->assertTrue($role->fresh()->hasPermissionTo('products.view'));
    }

    public function test_after_an_error_unchecked_permissions_stay_unchecked(): void
    {
        $role = Role::findOrCreate('cajero', 'web');
        $role->givePermissionTo('cash.open');
        Role::findOrCreate('otro', 'web');

        $this->actingAs($this->superAdmin())
            ->from('/roles/' . $role->id . '/edit')
            ->followingRedirects()
            ->put('/roles/' . $role->id, ['name' => 'otro'])
            ->assertSee('rf-errors', false)
            ->assertDontSee('value="cash.open" checked', false);
    }
}
