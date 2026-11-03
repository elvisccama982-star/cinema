<?php

namespace Tests\Feature;

use App\Models\Alquiler;
use App\Models\Caja;
use App\Models\Cobro;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SupervisionPanelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $nombre = 'Supervisora'): User
    {
        $user = User::factory()->create(['name' => $nombre]);
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));

        return $user;
    }

    private function caja(User $user, int $horas = 1): Caja
    {
        return Caja::create([
            'user_id' => $user->id,
            'monto_apertura' => 10,
            'fecha_apertura' => now('America/Lima')->subHours($horas),
            'estado' => 'abierta',
        ]);
    }

    private function servicio(array $datos = []): Alquiler
    {
        DB::statement('PRAGMA defer_foreign_keys = ON');

        return Alquiler::findOrFail(DB::table('alquileres')->insertGetId($datos + [
            'pelicula_id' => 999,
            'sala_id' => 999,
            'hora_entrada' => '18:30:00',
            'hora_salida' => '20:30:00',
            'precio' => 10,
            'cliente' => 'Ana',
            'metodo_pago' => 'yape',
            'estado' => 'pagado',
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    private function cobro(User $user, float $monto, string $metodo): void
    {
        Cobro::create([
            'alquiler_id' => $this->servicio(['metodo_pago' => $metodo])->id,
            'monto' => $monto,
            'vuelto' => 0,
            'user_id' => $user->id,
            'fecha_cobro' => now('America/Lima'),
        ]);
    }

    public function test_requires_permission(): void
    {
        $this->actingAs(User::factory()->create())->get('/supervision/panel')->assertForbidden();
    }

    public function test_every_open_cash_is_shown_with_its_own_income(): void
    {
        $ana = $this->admin('Cajera Ana');
        $luis = $this->admin('Cajero Luis');
        $this->caja($ana);
        $this->caja($luis);
        $this->cobro($ana, 30, 'efectivo');

        $respuesta = $this->actingAs($ana)->get('/supervision/panel')->assertOk()->assertSee('Cajera Ana')->assertSee('Cajero Luis');

        $cajas = $respuesta->viewData('cajasAbiertas')->keyBy(fn ($item) => $item->caja->user_id);
        $this->assertSame(30.0, (float) $cajas[$ana->id]->resumen['total_ingresos']);
        $this->assertSame(0.0, (float) $cajas[$luis->id]->resumen['total_ingresos']);
    }

    public function test_expected_cash_does_not_include_yape(): void
    {
        $ana = $this->admin();
        $this->caja($ana);
        $this->cobro($ana, 30, 'yape');

        $item = $this->actingAs($ana)->get('/supervision/panel')->viewData('cajasAbiertas')->first();

        $this->assertSame(10.0, (float) $item->resumen['saldo_esperado_efectivo']);
        $this->assertSame(30.0, (float) $item->resumen['total_ingresos']);
    }

    public function test_income_counts_charges_plus_direct_sales_without_double_counting(): void
    {
        $ana = $this->admin();
        $servicio = $this->servicio();
        Cobro::create(['alquiler_id' => $servicio->id, 'monto' => 24, 'vuelto' => 4, 'fecha_cobro' => now('America/Lima')]);
        // Cargada al servicio: ya está dentro de su cobro
        Venta::create(['alquiler_id' => $servicio->id, 'total' => 9, 'estado' => 'pagado']);
        Venta::create(['total' => 5, 'estado' => 'pagado']);
        Venta::create(['total' => 100, 'estado' => 'pendiente']);

        $this->actingAs($ana)->get('/supervision/panel')->assertViewHas('ingresosHoy', 25.0);
    }

    public function test_service_without_user_or_movie_does_not_break_the_panel(): void
    {
        $this->servicio(['estado' => 'pendiente', 'user_id' => null, 'cliente' => 'Cliente Pendiente']);

        $this->actingAs($this->admin())
            ->get('/supervision/panel')
            ->assertOk()
            ->assertSee('Cliente Pendiente')
            ->assertSee('Sin registrar')
            ->assertSee('06:30 PM')
            ->assertDontSee('ui-avatars.com', false);
    }

    public function test_paid_or_cancelled_services_are_not_listed_as_pending(): void
    {
        $this->servicio(['estado' => 'pagado', 'cliente' => 'Ya Pago']);
        $this->servicio(['estado' => 'cancelado', 'cliente' => 'Cancelado Cliente']);

        $this->actingAs($this->admin())
            ->get('/supervision/panel')
            ->assertDontSee('Ya Pago')
            ->assertDontSee('Cancelado Cliente')
            ->assertViewHas('serviciosActivosCantidad', 0);
    }

    public function test_all_extended_cash_boxes_are_alerted_and_match_the_menu(): void
    {
        $ana = $this->admin('Cajera Ana');
        $luis = $this->admin('Cajero Luis');
        $this->caja($ana, 50);
        $this->caja($luis, 30);
        Producto::create(['nombre' => 'Poco', 'precio' => 1, 'stock' => 1]);

        $this->actingAs($ana)->get('/supervision/panel')->assertViewHas('alertasActivas', 3);

        $this->actingAs($ana)
            ->get('/supervision/alertas')
            ->assertSee('Cajera Ana')
            ->assertSee('Cajero Luis')
            ->assertSee('2 cajas abiertas de más');
    }

    public function test_activity_is_hidden_without_audit_permission(): void
    {
        $permiso = \Spatie\Permission\Models\Permission::findOrCreate('supervision.view', 'web');
        $user = User::factory()->create();
        $user->givePermissionTo($permiso);

        $this->actingAs($user)->get('/supervision/panel')->assertOk()->assertDontSee('Actividad reciente');
    }
}
