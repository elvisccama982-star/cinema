<?php

namespace Tests\Feature;

use App\Models\Alquiler;
use App\Models\Cobro;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CobrosTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));

        return $user;
    }

    private function servicio(array $datos = []): Alquiler
    {
        // Estas pruebas no dependen de la película ni de la sala del servicio
        DB::statement('PRAGMA defer_foreign_keys = ON');

        $id = DB::table('alquileres')->insertGetId($datos + [
            'pelicula_id' => 1,
            'sala_id' => 1,
            'hora_entrada' => now(),
            'hora_salida' => now(),
            'precio' => 10,
            'cliente' => 'Ana',
            'metodo_pago' => 'yape',
            'estado' => 'pagado',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Alquiler::findOrFail($id);
    }

    private function cobro(float $monto, float $vuelto = 0, array $servicio = [], $fecha = null): Cobro
    {
        return Cobro::create([
            'alquiler_id' => $this->servicio($servicio)->id,
            'monto' => $monto,
            'vuelto' => $vuelto,
            'fecha_cobro' => $fecha ?? now('America/Lima'),
        ]);
    }

    public function test_requires_permission(): void
    {
        $this->actingAs(User::factory()->create())->get('/cobros')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/cobros/excel')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/cobros/exportar-pdf')->assertForbidden();
    }

    public function test_totals_cover_all_results_not_just_the_visible_page(): void
    {
        foreach (range(1, 20) as $i) {
            $this->cobro(10);
        }

        $this->actingAs($this->admin())
            ->get('/cobros')
            ->assertOk()
            ->assertViewHas('resumen', fn ($resumen) => (int) $resumen->cantidad === 20 && (float) $resumen->total === 200.0);
    }

    public function test_total_discounts_the_change_given(): void
    {
        $this->cobro(20, 5);

        $this->actingAs($this->admin())
            ->get('/cobros')
            ->assertViewHas('resumen', fn ($resumen) => (float) $resumen->total === 15.0 && (float) $resumen->vuelto === 5.0);
    }

    public function test_default_period_is_thirty_days_and_all_can_be_requested(): void
    {
        $this->cobro(10, 0, ['cliente' => 'Reciente']);
        $this->cobro(10, 0, ['cliente' => 'Antiguo'], now('America/Lima')->subDays(90));
        $admin = $this->admin();

        $this->actingAs($admin)->get('/cobros')->assertSee('Reciente')->assertDontSee('Antiguo');
        $this->actingAs($admin)->get('/cobros?rango=todo')->assertSee('Reciente')->assertSee('Antiguo');
    }

    public function test_filters_by_method_and_client(): void
    {
        $this->cobro(10, 0, ['cliente' => 'Paga Yape', 'metodo_pago' => 'plin']);
        $this->cobro(10, 0, ['cliente' => 'Paga Efectivo', 'metodo_pago' => 'efectivo']);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/cobros?metodo=yape')->assertSee('Paga Yape')->assertDontSee('Paga Efectivo');
        $this->actingAs($admin)->get('/cobros?buscar=Efectivo')->assertSee('Paga Efectivo')->assertDontSee('Paga Yape');
    }

    public function test_reversed_dates_are_swapped_and_invalid_ones_ignored(): void
    {
        $this->cobro(10);
        $hoy = now('America/Lima');
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get('/cobros?desde=' . $hoy->toDateString() . '&hasta=' . $hoy->copy()->subDays(2)->toDateString())
            ->assertViewHas('resumen', fn ($resumen) => (int) $resumen->cantidad === 1);

        $this->actingAs($admin)->get('/cobros?desde=no-es-fecha')->assertOk();
    }

    public function test_exports_work(): void
    {
        $this->cobro(10);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/cobros/exportar-pdf')->assertOk();
        ob_start();
        $respuesta = $this->actingAs($admin)->get('/cobros/excel');
        ob_end_clean();
        $respuesta->assertOk();
    }

    public function test_menu_links_to_cobros(): void
    {
        $this->actingAs($this->admin())->get('/profile')->assertSee(url('cobros'), false);
    }

    public function test_store_requires_permission(): void
    {
        $servicio = $this->servicio(['estado' => 'pendiente']);

        $this->actingAs(User::factory()->create())
            ->post('/cobros', ['alquiler_id' => $servicio->id, 'monto' => 10])
            ->assertForbidden();

        $this->assertSame(0, Cobro::count());
    }

    public function test_store_does_not_charge_twice_or_below_the_price(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/cobros', ['alquiler_id' => $this->servicio()->id, 'monto' => 10])
            ->assertSessionHasErrors('alquiler_id');

        $pendiente = $this->servicio(['estado' => 'pendiente']);
        $this->actingAs($admin)
            ->post('/cobros', ['alquiler_id' => $pendiente->id, 'monto' => 5])
            ->assertSessionHasErrors('monto');

        $this->assertSame(0, Cobro::count());

        $this->actingAs($admin)
            ->post('/cobros', ['alquiler_id' => $pendiente->id, 'monto' => 15])
            ->assertSessionHasNoErrors();

        $this->assertSame('5.00', Cobro::first()->vuelto);
    }
}
