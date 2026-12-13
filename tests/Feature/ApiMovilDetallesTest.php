<?php

namespace Tests\Feature;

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

/** Vistas de detalle (show) de película y producto en la app. */
class ApiMovilDetallesTest extends TestCase
{
    use RefreshDatabase;

    private function cabecera(): array
    {
        $user = User::factory()->create(['name' => 'Cajera Ana']);
        foreach (['movies.view', 'products.view', 'products.edit', 'rooms.view'] as $permiso) {
            $user->givePermissionTo(Permission::findOrCreate($permiso, 'web'));
        }
        [$token] = MobileTokenManager::issue($user, ['device_name' => 'cel', 'platform' => 'android', 'actor' => $user]);
        $this->actingAs($user);

        return ['Authorization' => 'Bearer ' . $token];
    }

    public function test_movie_detail_shows_service_in_progress_and_history(): void
    {
        $h = $this->cabecera();
        $categoria = Categoria::create(['nombre' => 'ANIMACION']);
        $pelicula = Pelicula::query()->forceCreate(['titulo' => 'A-1-COCO', 'duracion' => 105, 'formato' => 'HD', 'categoria_id' => $categoria->id, 'estado' => 'alquilada']);
        $sala = Sala::query()->forceCreate(['nombre' => '4', 'capacidad' => 2, 'tipo' => 'Normal', 'estado' => 'ocupada']);
        Alquiler::query()->forceCreate([
            'pelicula_id' => $pelicula->id, 'sala_id' => $sala->id, 'cliente' => 'Luis Paz', 'hora_entrada' => '20:00',
            'hora_salida' => '21:45', 'precio' => 15, 'estado' => 'pendiente', 'user_id' => auth()->id(),
        ]);

        $this->getJson('/api/mobile/peliculas/' . $pelicula->id, $h)
            ->assertOk()
            ->assertJsonPath('data.titulo', 'A-1-COCO')
            ->assertJsonPath('data.servicio_activo.sala', '4')
            ->assertJsonPath('data.servicio_activo.cliente', 'Luis Paz')
            ->assertJsonPath('data.servicio_activo.registrado_por', 'Cajera Ana')
            ->assertJsonPath('data.veces_alquilada', 1);
    }

    public function test_free_movie_has_no_service_in_progress(): void
    {
        $h = $this->cabecera();
        $pelicula = Pelicula::query()->forceCreate(['titulo' => 'RIO 2', 'duracion' => 101, 'formato' => 'HD', 'categoria_id' => Categoria::create(['nombre' => 'X'])->id, 'estado' => 'disponible']);

        $this->getJson('/api/mobile/peliculas/' . $pelicula->id, $h)
            ->assertOk()
            ->assertJsonPath('data.servicio_activo', null)
            ->assertJsonPath('data.veces_alquilada', 0)
            ->assertJsonPath('data.ultimo_servicio', null);
    }

    public function test_product_detail_shows_recent_stock_movements(): void
    {
        $h = $this->cabecera();
        $producto = Producto::create(['nombre' => 'Canchita', 'precio' => 6, 'stock' => 10]);
        $producto->movimientosStock()->create([
            'user_id' => auth()->id(), 'producto_nombre' => 'Canchita', 'tipo' => 'saldo_inicial', 'origen' => 'manual',
            'cantidad' => 10, 'stock_anterior' => 0, 'stock_nuevo' => 10,
        ]);

        $this->getJson('/api/mobile/productos/' . $producto->id, $h)
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Canchita')
            ->assertJsonCount(1, 'data.movimientos')
            ->assertJsonPath('data.movimientos.0.cantidad', 10)
            ->assertJsonPath('data.movimientos.0.responsable', 'Cajera Ana');
    }

    public function test_room_list_and_detail_show_current_service(): void
    {
        $h = $this->cabecera();
        $pelicula = Pelicula::query()->forceCreate(['titulo' => 'COCO', 'duracion' => 105, 'formato' => 'HD', 'categoria_id' => Categoria::create(['nombre' => 'X'])->id, 'estado' => 'alquilada']);
        $sala = Sala::query()->forceCreate(['nombre' => '7', 'capacidad' => 4, 'tipo' => 'VIP', 'estado' => 'ocupada']);
        Alquiler::query()->forceCreate([
            'pelicula_id' => $pelicula->id, 'sala_id' => $sala->id, 'cliente' => 'Rosa Diaz', 'hora_entrada' => '20:00',
            'hora_salida' => '21:45', 'precio' => 25, 'estado' => 'pendiente', 'user_id' => auth()->id(),
        ]);

        $this->getJson('/api/mobile/salas', $h)->assertOk()->assertJsonPath('data.data.0.servicio_actual.pelicula', 'COCO');

        $this->getJson('/api/mobile/salas/' . $sala->id, $h)
            ->assertOk()
            ->assertJsonPath('data.servicio_actual.cliente', 'Rosa Diaz')
            ->assertJsonPath('data.servicios_total', 1)
            ->assertJsonCount(1, 'data.ultimos_servicios');
    }

    public function test_product_photo_can_be_uploaded_and_removed(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $h = $this->cabecera();
        $producto = Producto::create(['nombre' => 'Gaseosa', 'precio' => 4, 'stock' => 5]);

        $this->post('/api/mobile/productos/' . $producto->id . '/imagen', [
            'imagen' => \Illuminate\Http\UploadedFile::fake()->image('foto.jpg', 800, 800),
        ], $h + ['Accept' => 'application/json'])->assertOk();

        $ruta = $producto->fresh()->imagen;
        $this->assertNotNull($ruta);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($ruta);

        $this->deleteJson('/api/mobile/productos/' . $producto->id . '/imagen', [], $h)->assertOk();
        $this->assertNull($producto->fresh()->imagen);
        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($ruta);
    }
}
