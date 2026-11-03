<?php

namespace Tests\Feature;

use App\Models\CategoriaProducto;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CategoriaProductosTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));

        return $user;
    }

    public function test_requires_permission(): void
    {
        $this->actingAs(User::factory()->create())->get('/categoria_productos')->assertForbidden();
    }

    public function test_all_categories_are_listed_not_only_the_first_ten(): void
    {
        foreach (range(1, 12) as $i) {
            CategoriaProducto::create(['nombre' => sprintf('CATEGORIA %02d', $i)]);
        }

        $this->actingAs($this->admin())
            ->get('/categoria_productos')
            ->assertOk()
            ->assertSee('CATEGORIA 12');
    }

    public function test_view_only_user_does_not_see_actions(): void
    {
        Permission::findOrCreate('products.view', 'web');
        $user = User::factory()->create();
        $user->givePermissionTo('products.view');
        CategoriaProducto::create(['nombre' => 'DULCES']);

        $this->actingAs($user)
            ->get('/categoria_productos')
            ->assertOk()
            ->assertSee('DULCES')
            ->assertDontSee('data-cat-open="crear"', false)
            ->assertDontSee('data-cat-open="editar"', false)
            ->assertDontSee('class="cat-delete"', false);
    }

    public function test_name_is_normalized_and_duplicates_rejected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/categoria_productos', ['nombre' => '  dulces   finos '])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categoria_productos', ['nombre' => 'DULCES FINOS']);

        $this->actingAs($admin)->post('/categoria_productos', ['nombre' => 'Dulces Finos'])->assertSessionHasErrors('nombre');
        $this->assertSame(1, CategoriaProducto::count());
    }

    public function test_validation_error_reopens_the_modal_with_the_message(): void
    {
        CategoriaProducto::create(['nombre' => 'DULCES']);

        $this->actingAs($this->admin())
            ->from('/categoria_productos')
            ->followingRedirects()
            ->post('/categoria_productos', ['nombre' => 'dulces', '_modal' => 'crear'])
            ->assertSee('Ya existe una categoría con ese nombre.')
            ->assertSee("abrir('crear'", false);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $categoria = CategoriaProducto::create(['nombre' => 'BEBIDAS']);
        $producto = Producto::create(['nombre' => 'Agua', 'precio' => 1, 'stock' => 1, 'categoria_id' => $categoria->id]);

        $this->actingAs($this->admin())
            ->delete('/categoria_productos/' . $categoria->id)
            ->assertSessionHasErrors('categoria');

        $this->assertDatabaseHas('categoria_productos', ['id' => $categoria->id]);
        $this->assertSame($categoria->id, $producto->fresh()->categoria_id);
    }

    public function test_empty_category_can_be_deleted_and_is_audited(): void
    {
        $categoria = CategoriaProducto::create(['nombre' => 'VACIA']);

        $this->actingAs($this->admin())
            ->delete('/categoria_productos/' . $categoria->id)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('categoria_productos', ['id' => $categoria->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'products.category.deleted']);
    }

    public function test_create_and_edit_addresses_open_the_modal(): void
    {
        $categoria = CategoriaProducto::create(['nombre' => 'DULCES']);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/categoria_productos/create')->assertRedirect('/categoria_productos?nueva=1');
        $this->actingAs($admin)->get('/categoria_productos/' . $categoria->id . '/edit')->assertRedirect('/categoria_productos?editar=' . $categoria->id);
    }

    public function test_movie_categories_still_work_with_the_shared_partials(): void
    {
        $this->actingAs($this->admin())
            ->get('/categorias')
            ->assertOk()
            ->assertSee('Se guardará en mayúsculas y aparecerá al registrar películas.')
            ->assertSee('cat-card', false);
    }
}
