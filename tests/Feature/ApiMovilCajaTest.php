<?php

namespace Tests\Feature;

use App\Models\Alquiler;
use App\Models\Caja;
use App\Models\Cobro;
use App\Models\Pelicula;
use App\Models\Sala;
use App\Models\User;
use App\Support\MobileTokenManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Caja y cobros desde la app de Android. */
class ApiMovilCajaTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private function cabecera(array $permisos = ['cash.view', 'cash.open', 'cash.close']): array
    {
        $this->user = User::factory()->create();
        foreach ($permisos as $permiso) {
            $this->user->givePermissionTo(Permission::findOrCreate($permiso, 'web'));
        }
        [$token] = MobileTokenManager::issue($this->user, ['device_name' => 'cel', 'platform' => 'android', 'actor' => $this->user]);

        return ['Authorization' => 'Bearer ' . $token];
    }

    public function test_status_without_open_cash_lists_bills_for_counting(): void
    {
        $datos = $this->getJson('/api/mobile/caja', $this->cabecera())->assertOk()->json('data');

        $this->assertNull($datos['abierta']);
        $this->assertCount(11, $datos['denominaciones']);
        $this->assertFalse($datos['pide_codigo_admin']);
    }

    public function test_open_then_refuse_a_second_one(): void
    {
        $h = $this->cabecera();

        $this->postJson('/api/mobile/caja/abrir', ['monto_apertura' => 50, 'observacion_apertura' => 'Turno tarde'], $h)
            ->assertCreated()
            ->assertJsonPath('data.estado', 'abierta')
            ->assertJsonPath('data.esperado_efectivo', 50);

        $this->postJson('/api/mobile/caja/abrir', ['monto_apertura' => 10], $h)->assertStatus(409);
        $this->assertSame(1, Caja::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'cash.opened']);
    }

    public function test_close_only_when_the_count_matches(): void
    {
        $h = $this->cabecera();
        $this->postJson('/api/mobile/caja/abrir', ['monto_apertura' => 50], $h)->assertCreated();

        $this->postJson('/api/mobile/caja/cerrar', ['arqueo' => ['billete_20' => 20]], $h)
            ->assertStatus(422)
            ->assertJsonPath('data.diferencia', -30);

        $this->postJson('/api/mobile/caja/cerrar', ['arqueo' => ['billete_50' => 50], 'observacion_cierre' => 'Todo bien'], $h)
            ->assertOk()
            ->assertJsonPath('data.estado', 'cerrada')
            ->assertJsonPath('data.monto_contado', 50);

        $this->assertDatabaseHas('cajas', ['estado' => 'cerrada', 'observacion_cierre' => 'Todo bien']);
    }

    public function test_daily_report_lists_today_shifts(): void
    {
        $h = $this->cabecera(['cash.view', 'cash.open']);
        $this->postJson('/api/mobile/caja/abrir', ['monto_apertura' => 30], $h)->assertCreated();

        $this->getJson('/api/mobile/caja/reporte-diario', $h)
            ->assertOk()
            ->assertJsonPath('data.resumen.abiertas', 1)
            ->assertJsonCount(1, 'data.turnos');
    }

    public function test_payments_list_with_totals(): void
    {
        $h = $this->cabecera(['cash.view']);
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Acción', 'created_at' => now(), 'updated_at' => now()]);
        $pelicula = Pelicula::query()->forceCreate(['titulo' => 'Avatar', 'duracion' => 120, 'formato' => 'HD', 'categoria_id' => $categoria, 'estado' => 'disponible']);
        $sala = Sala::query()->forceCreate(['nombre' => '3', 'capacidad' => 2, 'tipo' => 'VIP', 'estado' => 'disponible']);
        $servicio = Alquiler::query()->forceCreate(['pelicula_id' => $pelicula->id, 'sala_id' => $sala->id, 'cliente' => 'Ana', 'hora_entrada' => '14:00', 'hora_salida' => '16:00', 'precio' => 20, 'estado' => 'pagado', 'metodo_pago' => 'efectivo']);
        Cobro::create(['alquiler_id' => $servicio->id, 'monto' => 50, 'vuelto' => 30, 'user_id' => $this->user->id, 'fecha_cobro' => now()]);

        $this->getJson('/api/mobile/cobros?rango=todo', $h)
            ->assertOk()
            ->assertJsonPath('resumen.cantidad', 1)
            ->assertJsonPath('resumen.total', 20)
            ->assertJsonPath('data.data.0.neto', 20)
            ->assertJsonPath('data.data.0.metodo', 'Efectivo');
    }

    public function test_super_admin_needs_the_admin_code_to_open(): void
    {
        $h = $this->cabecera();
        $this->user->assignRole(\Spatie\Permission\Models\Role::findOrCreate('super-admin', 'web'));

        $this->postJson('/api/mobile/caja/abrir', ['monto_apertura' => 50], $h)->assertStatus(422);
        $this->postJson('/api/mobile/caja/abrir', ['monto_apertura' => 50, 'codigo_admin' => 'incorrecto'], $h)->assertStatus(422);
        $this->assertSame(0, Caja::count());
    }

    public function test_requires_cash_permission(): void
    {
        $h = $this->cabecera(['services.view']);

        $this->getJson('/api/mobile/caja', $h)->assertForbidden();
        $this->postJson('/api/mobile/caja/abrir', ['monto_apertura' => 10], $h)->assertForbidden();
        $this->getJson('/api/mobile/cobros', $h)->assertForbidden();
    }
}
