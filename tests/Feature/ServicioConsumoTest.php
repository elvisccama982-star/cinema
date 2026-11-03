<?php

namespace Tests\Feature;

use App\Models\AdminCode;
use App\Models\Alquiler;
use App\Models\Caja;
use App\Models\Pelicula;
use App\Models\Producto;
use App\Models\Sala;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ServicioConsumoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        DB::statement('PRAGMA defer_foreign_keys = ON');
        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::findOrCreate('super-admin', 'web'));
        Caja::create(['user_id' => $this->admin->id, 'monto_apertura' => 0, 'fecha_apertura' => now('America/Lima'), 'estado' => 'abierta']);
        AdminCode::create(['code' => '1234']);
    }

    private function servicio(array $datos = []): Alquiler
    {
        return Alquiler::create($datos + [
            'cliente' => 'Ana Prueba',
            'pelicula_id' => 1,
            'sala_id' => 1,
            'hora_entrada' => '10:00:00',
            'hora_salida' => '12:00:00',
            'precio' => 20,
            'estado' => 'pendiente',
            'user_id' => $this->admin->id,
        ]);
    }

    private function cargar(Alquiler $servicio, int $cantidad = 2, array $extra = [])
    {
        $producto = Producto::create(['nombre' => 'Cancha', 'precio' => 5, 'stock' => 10]);

        return $this->actingAs($this->admin)->postJson('/ventas', $extra + [
            'alquiler_id' => $servicio->id,
            'productos' => [['id' => $producto->id, 'cantidad' => $cantidad]],
        ]);
    }

    public function test_cart_button_opens_the_pos_on_that_service(): void
    {
        $servicio = $this->servicio();
        $url = route('ventas.crear', ['alquiler' => $servicio->id]);

        $this->actingAs($this->admin)
            ->get('/alquileres')
            ->assertOk()
            ->assertSee('href="' . $url . '"', false);

        $this->actingAs($this->admin)
            ->get($url)
            ->assertOk()
            ->assertViewHas('servicioInicial', $servicio->id)
            ->assertSee('value="servicio" checked', false);
    }

    public function test_cart_button_is_hidden_for_cancelled_services_and_without_permission(): void
    {
        $cancelado = $this->servicio(['estado' => 'cancelado']);
        $url = route('ventas.crear', ['alquiler' => $cancelado->id]);

        $this->actingAs($this->admin)->get('/alquileres')->assertDontSee('href="' . $url . '"', false);

        $activo = $this->servicio();
        \Spatie\Permission\Models\Permission::findOrCreate('services.view', 'web');
        $sinVenta = User::factory()->create();
        $sinVenta->givePermissionTo('services.view');

        $this->actingAs($sinVenta)
            ->get('/alquileres')
            ->assertOk()
            ->assertDontSee('href="' . route('ventas.crear', ['alquiler' => $activo->id]) . '"', false);
    }

    public function test_unknown_service_in_the_url_does_not_preselect(): void
    {
        $this->actingAs($this->admin)->get('/ventas/crear?alquiler=999')->assertOk()->assertViewHas('servicioInicial', null);
    }

    public function test_list_shows_units_and_amount_loaded_to_the_service(): void
    {
        $servicio = $this->servicio();
        $this->cargar($servicio, 3)->assertOk();

        $this->actingAs($this->admin)
            ->get('/alquileres')
            ->assertSee('+ S/ 15.00 en productos')
            ->assertSee('<span class="cart-badge" aria-hidden="true">3</span>', false);
    }

    public function test_products_are_charged_with_the_service(): void
    {
        $servicio = $this->servicio();
        $this->cargar($servicio)->assertOk()->assertJson(['estado' => 'pendiente']);

        $this->actingAs($this->admin)
            ->getJson('/alquileres/' . $servicio->id . '/productos-subtotal')
            ->assertJson(['subtotal' => 10]);

        $this->actingAs($this->admin)
            ->postJson('/alquileres/cobrar/' . $servicio->id, ['metodo_pago' => 'yape'])
            ->assertOk()
            ->assertJson(['total_cobrado' => 30, 'productos_total' => 10]);

        $venta = Venta::first();
        $this->assertSame('pagado', $venta->estado);
        $this->assertSame('yape', $venta->metodo_pago);
        $this->assertSame($this->admin->id, (int) $venta->charged_by);
        $this->assertSame('pagado', $servicio->fresh()->estado);
    }

    public function test_cash_register_does_not_count_the_products_twice(): void
    {
        $servicio = $this->servicio();
        $this->cargar($servicio)->assertOk();
        $this->actingAs($this->admin)->postJson('/alquileres/cobrar/' . $servicio->id, ['metodo_pago' => 'yape'])->assertOk();

        $this->actingAs($this->admin)
            ->get('/caja/cierre')
            ->assertViewHas('resumen', fn ($r) => (float) $r['total_ventas'] === 0.0 && (float) $r['ingresos_yape'] === 30.0);
    }

    public function test_charge_preview_matches_the_charge_when_a_coupon_was_used(): void
    {
        \App\Models\PromotionCode::create(['code' => 'CINE2', 'name' => 'General', 'discount_type' => 'fixed', 'discount_value' => 2, 'applies_to' => 'both', 'active' => true]);
        $servicio = $this->servicio();
        $this->cargar($servicio, 2, ['promotion_code' => 'CINE2'])->assertOk();

        $this->actingAs($this->admin)
            ->getJson('/alquileres/' . $servicio->id . '/productos-subtotal')
            ->assertJson(['subtotal' => 8])
            ->assertJsonFragment(['nombre' => 'Descuento CINE2', 'line_total' => -2]);

        $this->actingAs($this->admin)
            ->postJson('/alquileres/cobrar/' . $servicio->id, ['metodo_pago' => 'plin'])
            ->assertJson(['total_cobrado' => 28]);
    }

    public function test_paid_service_only_charges_the_new_products(): void
    {
        $servicio = $this->servicio(['estado' => 'pagado']);
        $this->cargar($servicio)->assertOk();

        $this->actingAs($this->admin)
            ->postJson('/alquileres/cobrar/' . $servicio->id, ['metodo_pago' => 'yape'])
            ->assertOk()
            ->assertJson(['total_cobrado' => 10]);
    }

    public function test_products_cannot_be_loaded_to_a_cancelled_service(): void
    {
        $this->cargar($this->servicio(['estado' => 'cancelado']))->assertStatus(422);

        $this->assertSame(0, Venta::count());
    }

    public function test_service_with_pending_products_cannot_be_deleted(): void
    {
        $servicio = $this->servicio();
        $this->cargar($servicio)->assertOk();

        $this->actingAs($this->admin)
            ->postJson('/alquileres/' . $servicio->id . '/eliminar', ['codigo_admin' => '1234'])
            ->assertStatus(422);
        $this->actingAs($this->admin)
            ->delete('/alquileres/' . $servicio->id, ['codigo_admin' => '1234'])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('alquileres', ['id' => $servicio->id]);
        $this->assertSame($servicio->id, (int) Venta::first()->alquiler_id);
    }

    public function test_deleting_a_service_removes_it_and_frees_the_room(): void
    {
        $sala = DB::table('salas')->insertGetId(['nombre' => 'S1', 'tipo' => 'Normal', 'capacidad' => 10, 'estado' => 'ocupado', 'created_at' => now(), 'updated_at' => now()]);
        $porRuta = $this->servicio(['sala_id' => $sala]);
        $conCodigo = $this->servicio(['sala_id' => $sala]);

        $this->actingAs($this->admin)
            ->delete('/alquileres/' . $porRuta->id, ['codigo_admin' => '1234'])
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('alquileres', ['id' => $porRuta->id]);
        $this->assertDatabaseHas('salas', ['id' => $sala, 'estado' => 'ocupado']);

        $this->actingAs($this->admin)
            ->postJson('/alquileres/' . $conCodigo->id . '/eliminar', ['codigo_admin' => '1234'])
            ->assertOk();
        $this->assertDatabaseMissing('alquileres', ['id' => $conCodigo->id]);
        $this->assertDatabaseHas('salas', ['id' => $sala, 'estado' => 'disponible']);
    }

    public function test_cancelled_service_cannot_be_charged(): void
    {
        $servicio = $this->servicio(['estado' => 'cancelado']);

        $this->actingAs($this->admin)
            ->get('/alquileres')
            ->assertOk()
            ->assertDontSee('btn-cobrar-vivid btn-cobrar', false);

        $this->actingAs($this->admin)
            ->postJson('/alquileres/cobrar/' . $servicio->id, ['metodo_pago' => 'yape'])
            ->assertStatus(422)
            ->assertJson(['mensaje' => 'Este servicio está cancelado: no se puede cobrar.']);

        $this->assertSame('cancelado', $servicio->fresh()->estado);
        $this->assertSame(0, $servicio->cobros()->count());
    }

    public function test_pending_service_can_still_be_charged_from_the_list(): void
    {
        $this->servicio();

        $this->actingAs($this->admin)->get('/alquileres')->assertSee('btn-cobrar-vivid btn-cobrar', false);
    }

    public function test_cancelled_birthday_service_cannot_be_finished(): void
    {
        $servicio = $this->servicio(['estado' => 'cancelado', 'is_cumple' => true, 'precio' => 0]);

        $this->actingAs($this->admin)
            ->postJson('/alquileres/' . $servicio->id . '/finalizar-cumple')
            ->assertStatus(422);

        $this->assertSame('cancelado', $servicio->fresh()->estado);
    }

    public function test_cancelled_service_does_not_keep_the_room_busy(): void
    {
        $sala = DB::table('salas')->insertGetId(['nombre' => 'S1', 'tipo' => 'Normal', 'capacidad' => 10, 'estado' => 'ocupado', 'created_at' => now(), 'updated_at' => now()]);
        $this->servicio(['sala_id' => $sala, 'estado' => 'cancelado']);
        $enCurso = $this->servicio(['sala_id' => $sala]);

        $this->actingAs($this->admin)
            ->postJson('/alquileres/cobrar/' . $enCurso->id, ['metodo_pago' => 'yape'])
            ->assertOk();

        $this->assertDatabaseHas('salas', ['id' => $sala, 'estado' => 'disponible']);
    }

    public function test_room_stays_busy_while_another_service_is_in_progress(): void
    {
        $sala = DB::table('salas')->insertGetId(['nombre' => 'S1', 'tipo' => 'Normal', 'capacidad' => 10, 'estado' => 'ocupado', 'created_at' => now(), 'updated_at' => now()]);
        $this->servicio(['sala_id' => $sala]);
        $otro = $this->servicio(['sala_id' => $sala]);

        $this->actingAs($this->admin)
            ->postJson('/alquileres/' . $otro->id . '/liberar')
            ->assertOk();

        $this->assertDatabaseHas('salas', ['id' => $sala, 'estado' => 'ocupado']);
    }

    public function test_releasing_a_room_frees_it_when_only_cancelled_services_remain(): void
    {
        $sala = DB::table('salas')->insertGetId(['nombre' => 'S1', 'tipo' => 'Normal', 'capacidad' => 10, 'estado' => 'ocupado', 'created_at' => now(), 'updated_at' => now()]);
        $this->servicio(['sala_id' => $sala, 'estado' => 'cancelado']);
        $otro = $this->servicio(['sala_id' => $sala]);

        $this->actingAs($this->admin)
            ->postJson('/alquileres/' . $otro->id . '/liberar')
            ->assertOk();

        $this->assertDatabaseHas('salas', ['id' => $sala, 'estado' => 'disponible']);
    }

    public function test_releasing_warns_about_pending_products(): void
    {
        $servicio = $this->servicio();
        $this->cargar($servicio)->assertOk();

        $this->actingAs($this->admin)
            ->postJson('/alquileres/' . $servicio->id . '/liberar')
            ->assertOk()
            ->assertJsonFragment(['success' => 'Sala liberada correctamente. Sus productos siguen pendientes: cóbralos desde Ventas.']);
    }

    public function test_birthday_service_says_products_are_charged_apart(): void
    {
        $this->servicio(['is_cumple' => true, 'precio' => 0]);

        $this->actingAs($this->admin)
            ->get('/ventas/crear')
            ->assertSee('Cumpleaños en sala (se cobra aparte)')
            ->assertSee('data-estado="cumple"', false);
    }

    public function test_detail_page_links_to_add_products(): void
    {
        $servicio = $this->servicio();

        $this->actingAs($this->admin)
            ->get('/alquileres/' . $servicio->id)
            ->assertOk()
            ->assertSee('Agregar productos');
    }

    public function test_ticket_lists_the_products(): void
    {
        $sala = Sala::query()->first();
        $pelicula = Pelicula::query()->first();
        $servicio = $this->servicio(array_filter(['sala_id' => $sala?->id, 'pelicula_id' => $pelicula?->id]));
        $this->cargar($servicio)->assertOk();

        $html = view('alquileres.ticket_pdf', [
            'alquiler' => $servicio->fresh(['pelicula', 'sala', 'ventas.detalles.producto']),
            'qrSrc' => null,
            'codigo' => 'X',
            'metodoPago' => 'efectivo',
        ])->render();

        $this->assertStringContainsString('Cancha x2 | S/ 10.00', $html);
        $this->assertStringContainsString('S/ 30.00', $html);
    }
}
