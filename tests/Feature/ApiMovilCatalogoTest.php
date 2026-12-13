<?php

namespace Tests\Feature;

use App\Models\AdminCode;
use App\Models\Alquiler;
use App\Models\Categoria;
use App\Models\Pelicula;
use App\Models\Producto;
use App\Models\Sala;
use App\Models\User;
use App\Support\MobileTokenManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Catálogo, categorías y kardex desde la app de Android. */
class ApiMovilCatalogoTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private function cabecera(array $permisos): array
    {
        $this->user = User::factory()->create();
        foreach ($permisos as $permiso) {
            $this->user->givePermissionTo(Permission::findOrCreate($permiso, 'web'));
        }
        [$token] = MobileTokenManager::issue($this->user, ['device_name' => 'cel', 'platform' => 'android', 'actor' => $this->user]);

        return ['Authorization' => 'Bearer ' . $token];
    }

    public function test_movie_categories_follow_web_rules(): void
    {
        $h = $this->cabecera(['categories.view', 'categories.create', 'categories.edit', 'categories.delete']);

        $id = $this->postJson('/api/mobile/categorias/peliculas', ['nombre' => '  acción   pura '], $h)
            ->assertCreated()->assertJsonPath('data.nombre', 'ACCIÓN PURA')->json('data.id');
        $this->postJson('/api/mobile/categorias/peliculas', ['nombre' => 'Acción pura'], $h)->assertStatus(422);
        $this->putJson("/api/mobile/categorias/peliculas/$id", ['nombre' => 'terror'], $h)->assertOk()->assertJsonPath('data.nombre', 'TERROR');

        Pelicula::query()->forceCreate(['titulo' => 'It', 'duracion' => 100, 'formato' => 'HD', 'categoria_id' => $id, 'estado' => 'disponible']);
        $this->getJson('/api/mobile/categorias/peliculas', $h)->assertOk()->assertJsonPath('data.0.usos', 1);
        $this->deleteJson("/api/mobile/categorias/peliculas/$id", [], $h)->assertStatus(422);
    }

    public function test_product_categories_use_product_permissions(): void
    {
        $h = $this->cabecera(['categories.create']);
        $this->postJson('/api/mobile/categorias/productos', ['nombre' => 'Dulces'], $h)->assertForbidden();

        $h = $this->cabecera(['products.view', 'products.create', 'products.delete']);
        $id = $this->postJson('/api/mobile/categorias/productos', ['nombre' => 'Dulces'], $h)->assertCreated()->json('data.id');
        $this->deleteJson("/api/mobile/categorias/productos/$id", [], $h)->assertOk();
    }

    public function test_kardex_and_stock_adjustments(): void
    {
        AdminCode::create(['code' => '1234']);
        $h = $this->cabecera(['products.view', 'products.create', 'products.edit']);

        $id = $this->postJson('/api/mobile/productos', ['nombre' => 'Popcorn', 'precio' => 5, 'stock' => 10], $h)->assertCreated()->json('data.id');
        $this->assertDatabaseHas('movimientos_stock', ['producto_id' => $id, 'user_id' => $this->user->id, 'origen' => 'app_movil']);

        $this->postJson("/api/mobile/productos/$id/ajustar-stock", ['tipo_ajuste' => 'entrada', 'cantidad' => 5, 'motivo' => 'Compra'], $h)
            ->assertOk()->assertJsonPath('stock', 15);
        $this->postJson("/api/mobile/productos/$id/ajustar-stock", ['tipo_ajuste' => 'salida', 'cantidad' => 50, 'motivo' => 'Merma'], $h)
            ->assertStatus(422);
        $this->postJson("/api/mobile/productos/$id/ajustar-stock", ['tipo_ajuste' => 'entrada', 'cantidad' => 20, 'motivo' => 'Compra grande'], $h)
            ->assertStatus(422);
        $this->postJson("/api/mobile/productos/$id/ajustar-stock", ['tipo_ajuste' => 'entrada', 'cantidad' => 20, 'motivo' => 'Compra grande', 'codigo_admin' => '1234'], $h)
            ->assertOk()->assertJsonPath('stock', 35);

        $this->getJson("/api/mobile/kardex?producto_id=$id", $h)
            ->assertOk()
            ->assertJsonPath('resumen.movimientos', 3)
            ->assertJsonPath('producto.cuadra', true)
            ->assertJsonPath('data.data.0.cantidad', 20);
    }

    public function test_deletes_need_admin_code_and_keep_history(): void
    {
        AdminCode::create(['code' => '1234']);
        $h = $this->cabecera(['movies.delete', 'rooms.delete', 'products.delete']);
        $categoria = Categoria::create(['nombre' => 'ACCION']);
        $pelicula = Pelicula::query()->forceCreate(['titulo' => 'Avatar', 'duracion' => 120, 'formato' => 'HD', 'categoria_id' => $categoria->id, 'estado' => 'disponible']);
        $sala = Sala::query()->forceCreate(['nombre' => '3', 'capacidad' => 2, 'tipo' => 'VIP', 'estado' => 'disponible']);
        $libre = Sala::query()->forceCreate(['nombre' => '9', 'capacidad' => 2, 'tipo' => 'Normal', 'estado' => 'disponible']);
        Alquiler::query()->forceCreate(['pelicula_id' => $pelicula->id, 'sala_id' => $sala->id, 'cliente' => 'Ana', 'hora_entrada' => '14:00', 'hora_salida' => '16:00', 'precio' => 20, 'estado' => 'pagado']);
        $producto = Producto::query()->forceCreate(['nombre' => 'Agua', 'precio' => 2, 'stock' => 3]);

        $this->deleteJson("/api/mobile/peliculas/{$pelicula->id}", [], $h)->assertStatus(422);
        $this->deleteJson("/api/mobile/peliculas/{$pelicula->id}", ['codigo_admin' => '1234'], $h)->assertStatus(422);
        $this->assertDatabaseHas('peliculas', ['id' => $pelicula->id]);

        $this->deleteJson("/api/mobile/salas/{$sala->id}", ['codigo_admin' => '1234'], $h)->assertStatus(422);
        $this->deleteJson("/api/mobile/salas/{$libre->id}", ['codigo_admin' => 'mal'], $h)->assertStatus(422);
        $this->deleteJson("/api/mobile/salas/{$libre->id}", ['codigo_admin' => '1234'], $h)->assertOk();
        $this->deleteJson("/api/mobile/productos/{$producto->id}", ['codigo_admin' => '1234'], $h)->assertOk();
        $this->assertDatabaseMissing('productos', ['id' => $producto->id]);
    }

    public function test_room_and_movie_status_are_automatic(): void
    {
        $h = $this->cabecera(['rooms.create', 'rooms.edit', 'movies.create']);
        $categoria = Categoria::create(['nombre' => 'ACCION']);

        $id = $this->postJson('/api/mobile/salas', ['nombre' => '7', 'capacidad' => 4, 'tipo' => 'vip', 'estado' => 'ocupado'], $h)
            ->assertCreated()->assertJsonPath('data.tipo', 'VIP')->assertJsonPath('data.estado', 'disponible')->json('data.id');
        $this->putJson("/api/mobile/salas/$id", ['nombre' => '7', 'capacidad' => 4, 'tipo' => 'Normal', 'estado' => 'mantenimiento'], $h)
            ->assertOk()->assertJsonPath('data.estado', 'mantenimiento');

        $this->postJson('/api/mobile/peliculas', ['titulo' => 'Dune', 'duracion' => 150, 'formato' => 'HD', 'categoria_id' => $categoria->id, 'estado' => 'alquilada'], $h)
            ->assertCreated()->assertJsonPath('data.estado', 'disponible');
    }
}
