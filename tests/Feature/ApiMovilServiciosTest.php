<?php

namespace Tests\Feature;

use App\Models\Alquiler;
use App\Models\Pelicula;
use App\Models\Sala;
use App\Models\User;
use App\Models\Venta;
use App\Support\MobileTokenManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Lo que usa la app de Android para mostrar y cobrar servicios. */
class ApiMovilServiciosTest extends TestCase
{
    use RefreshDatabase;

    private function cabecera(array $permisos = ['services.view']): array
    {
        $user = User::factory()->create();
        foreach ($permisos as $permiso) {
            $user->givePermissionTo(Permission::findOrCreate($permiso, 'web'));
        }
        [$token] = MobileTokenManager::issue($user, ['device_name' => 'cel', 'platform' => 'android', 'actor' => $user]);

        return ['Authorization' => 'Bearer ' . $token];
    }

    private function servicio(array $datos = []): Alquiler
    {
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Acción', 'created_at' => now(), 'updated_at' => now()]);
        $pelicula = Pelicula::query()->forceCreate(['titulo' => 'Avatar', 'duracion' => 120, 'formato' => 'HD', 'categoria_id' => $categoria, 'estado' => 'alquilada']);
        $sala = Sala::query()->forceCreate(['nombre' => '3', 'capacidad' => 2, 'tipo' => 'VIP', 'estado' => 'ocupado']);

        return Alquiler::query()->forceCreate($datos + [
            'pelicula_id' => $pelicula->id, 'sala_id' => $sala->id, 'cliente' => 'Ana Quispe',
            'hora_entrada' => '14:00:00', 'hora_salida' => '16:00:00', 'precio' => 20, 'estado' => 'pendiente',
        ]);
    }

    public function test_list_includes_products_to_charge_and_real_schedule(): void
    {
        $servicio = $this->servicio();
        Venta::query()->forceCreate(['alquiler_id' => $servicio->id, 'total' => 7.5, 'estado' => 'pendiente', 'monto_pagado' => 0, 'vuelto' => 0]);
        Venta::query()->forceCreate(['alquiler_id' => $servicio->id, 'total' => 3, 'estado' => 'pagado', 'monto_pagado' => 3, 'vuelto' => 0]);

        $fila = $this->getJson('/api/mobile/alquileres', $this->cabecera())->assertOk()->json('data.data.0');

        $this->assertSame(7.5, $fila['productos_pendientes']);
        $this->assertSame(27.5, $fila['total_cobrar']);
        $this->assertSame('VIP', $fila['sala_tipo']);
        $this->assertTrue($fila['admite_consumo']);
        $this->assertStringContainsString('T14:00:00', $fila['inicio']);
        $this->assertStringContainsString('T16:00:00', $fila['fin']);
    }

    public function test_paid_service_only_owes_its_products(): void
    {
        $servicio = $this->servicio(['estado' => 'pagado']);

        $this->getJson('/api/mobile/alquileres/' . $servicio->id, $this->cabecera())
            ->assertOk()
            ->assertJsonPath('data.total_cobrar', 0)
            ->assertJsonPath('data.productos_pendientes', 0);
    }

    public function test_list_requires_permission(): void
    {
        $this->servicio();

        $this->getJson('/api/mobile/alquileres', $this->cabecera([]))->assertForbidden();
    }
}
