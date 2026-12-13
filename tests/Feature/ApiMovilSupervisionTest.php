<?php

namespace Tests\Feature;

use App\Models\Alquiler;
use App\Models\Categoria;
use App\Models\Cobro;
use App\Models\Pelicula;
use App\Models\Producto;
use App\Models\Sala;
use App\Models\User;
use App\Support\MobileTokenManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Ingresos, panel de supervisión, alertas y responsables desde la app. */
class ApiMovilSupervisionTest extends TestCase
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

    private function servicioCobrado(): Alquiler
    {
        $categoria = Categoria::create(['nombre' => 'ACCION']);
        $pelicula = Pelicula::query()->forceCreate(['titulo' => 'Avatar', 'duracion' => 120, 'formato' => 'HD', 'categoria_id' => $categoria->id, 'estado' => 'disponible']);
        $sala = Sala::query()->forceCreate(['nombre' => '3', 'capacidad' => 2, 'tipo' => 'VIP', 'estado' => 'disponible']);
        $servicio = Alquiler::query()->forceCreate(['pelicula_id' => $pelicula->id, 'sala_id' => $sala->id, 'cliente' => 'Ana', 'hora_entrada' => '14:00', 'hora_salida' => '16:00', 'precio' => 20, 'estado' => 'pagado', 'metodo_pago' => 'yape', 'user_id' => $this->user->id]);
        Cobro::create(['alquiler_id' => $servicio->id, 'monto' => 20, 'vuelto' => 0, 'user_id' => $this->user->id, 'fecha_cobro' => now()]);

        return $servicio;
    }

    public function test_income_report(): void
    {
        $h = $this->cabecera(['reports.view']);
        $this->servicioCobrado();

        $this->getJson('/api/mobile/reportes/ingresos', $h)
            ->assertOk()
            ->assertJsonPath('data.resumen.total', 20)
            ->assertJsonPath('data.resumen.n_servicios', 1)
            ->assertJsonPath('data.por_metodo.0.clave', 'yape')
            ->assertJsonPath('data.movimientos.0.titulo', 'Avatar')
            ->assertJsonPath('data.grafico.por_hora', true);
    }

    public function test_supervision_panel_and_alerts(): void
    {
        $h = $this->cabecera(['supervision.view']);
        $this->servicioCobrado();
        Producto::query()->forceCreate(['nombre' => 'Agua', 'precio' => 2, 'stock' => 1]);
        Producto::query()->forceCreate(['nombre' => 'Chocolate', 'precio' => 3, 'stock' => 20, 'fecha_vencimiento' => now()->subDay()->toDateString()]);

        $this->getJson('/api/mobile/supervision/panel', $h)
            ->assertOk()
            ->assertJsonPath('data.ingresos_hoy', 20)
            ->assertJsonPath('data.cobros_hoy', 1)
            ->assertJsonCount(6, 'data.destacadas');

        $this->getJson('/api/mobile/supervision/alertas', $h)
            ->assertOk()
            ->assertJsonPath('data.resumen.stock_bajo', 1)
            ->assertJsonPath('data.resumen.vencidos', 1)
            ->assertJsonPath('data.vencidos.0.nombre', 'Chocolate');
    }

    public function test_responsables(): void
    {
        $h = $this->cabecera(['reports.view']);
        $this->servicioCobrado();

        $this->getJson('/api/mobile/supervision/responsables?rango=todo', $h)
            ->assertOk()
            ->assertJsonPath('data.resumen.cobros_cantidad', 1)
            ->assertJsonPath('data.cobros.0.total_cobrado', 20)
            ->assertJsonPath('data.servicios.0.cantidad_servicios', 1);
    }

    public function test_permissions(): void
    {
        $h = $this->cabecera(['services.view']);
        $this->getJson('/api/mobile/reportes/ingresos', $h)->assertForbidden();
        $this->getJson('/api/mobile/supervision/panel', $h)->assertForbidden();
        $this->getJson('/api/mobile/supervision/responsables', $h)->assertForbidden();
    }
}
