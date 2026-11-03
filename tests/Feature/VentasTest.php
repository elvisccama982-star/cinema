<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaDetalle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VentasTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));

        return $user;
    }

    private function venta(array $datos = [], ?Producto $producto = null, int $cantidad = 2, $fecha = null): Venta
    {
        $venta = Venta::create($datos + ['total' => 10, 'estado' => 'pagado']);

        if ($producto) {
            VentaDetalle::create([
                'venta_id' => $venta->id,
                'producto_id' => $producto->id,
                'cantidad' => $cantidad,
                'precio_unitario' => 5,
                'subtotal' => 5 * $cantidad,
            ]);
        }

        if ($fecha) {
            $venta->forceFill(['created_at' => $fecha])->save();
        }

        return $venta;
    }

    private function producto(string $nombre = 'Cancha', int $stock = 3): Producto
    {
        return Producto::create(['nombre' => $nombre, 'precio' => 5, 'stock' => $stock]);
    }

    public function test_requires_permission(): void
    {
        $this->actingAs(User::factory()->create())->get('/ventas')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/ventas/excel')->assertForbidden();
    }

    public function test_status_filter_works(): void
    {
        $this->venta(['estado' => 'pagado'], $this->producto('Vendida'));
        $this->venta(['estado' => 'pendiente'], $this->producto('Debida'));

        $this->actingAs($this->admin())
            ->get('/ventas?estado=pendiente')
            ->assertOk()
            ->assertSee('Debida')
            ->assertDontSee('Vendida');
    }

    public function test_search_does_not_skip_the_date_filter(): void
    {
        $this->venta([], $this->producto('Reciente Cola'));
        $this->venta([], $this->producto('Antigua Cola'), 2, now('America/Lima')->subDays(90));

        $this->actingAs($this->admin())
            ->get('/ventas?buscar=Cola')
            ->assertSee('Reciente Cola')
            ->assertDontSee('Antigua Cola');
    }

    public function test_totals_separate_charged_from_pending(): void
    {
        $this->venta(['total' => 30, 'estado' => 'pagado']);
        $this->venta(['total' => 12, 'estado' => 'pendiente']);

        $this->actingAs($this->admin())
            ->get('/ventas')
            ->assertViewHas('resumen', fn ($r) => (float) $r->cobrado === 30.0 && (float) $r->por_cobrar === 12.0 && (int) $r->cantidad === 2);
    }

    public function test_pending_outside_the_period_are_still_announced(): void
    {
        $this->venta(['estado' => 'pendiente', 'total' => 7], null, 0, now('America/Lima')->subDays(90));

        $this->actingAs($this->admin())->get('/ventas')->assertSee('1 venta por cobrar');
    }

    public function test_page_links_keep_the_filters(): void
    {
        foreach (range(1, 20) as $i) {
            $this->venta(['estado' => 'pendiente']);
        }

        $this->actingAs($this->admin())
            ->get('/ventas?estado=pendiente')
            ->assertSee('estado=pendiente&amp;page=2', false);
    }

    public function test_paid_sale_cannot_be_charged_again(): void
    {
        $venta = $this->venta(['estado' => 'pagado', 'monto_pagado' => 10, 'metodo_pago' => 'efectivo']);
        $this->abrirCaja($admin = $this->admin());

        $this->actingAs($admin)
            ->postJson('/ventas/' . $venta->id . '/cobrar', ['monto_pagado' => 50, 'metodo_pago' => 'yape'])
            ->assertStatus(409);

        $this->assertSame('efectivo', $venta->fresh()->metodo_pago);
    }

    public function test_charge_validation_answers_422(): void
    {
        $venta = $this->venta(['estado' => 'pendiente']);
        $this->abrirCaja($admin = $this->admin());

        $this->actingAs($admin)
            ->postJson('/ventas/' . $venta->id . '/cobrar', ['monto_pagado' => 50, 'metodo_pago' => 'bitcoin'])
            ->assertStatus(422);
    }

    public function test_charge_uses_the_sale_total_after_discount(): void
    {
        $producto = $this->producto();
        $venta = $this->venta(['estado' => 'pendiente', 'total' => 8, 'total_original' => 10, 'descuento_monto' => 2], $producto);
        $this->abrirCaja($admin = $this->admin());

        $this->actingAs($admin)
            ->postJson('/ventas/' . $venta->id . '/cobrar', ['monto_pagado' => 10, 'metodo_pago' => 'efectivo'])
            ->assertOk();

        $this->assertSame('2.00', $venta->fresh()->vuelto);
        $this->assertSame('pagado', $venta->fresh()->estado);
    }

    public function test_deleting_a_sale_returns_stock_and_records_the_movement(): void
    {
        $producto = $this->producto('Cancha', 3);
        $venta = $this->venta([], $producto, 2);
        $this->codigoAdmin('1234');

        $this->actingAs($this->admin())
            ->postJson('/ventas/' . $venta->id . '/eliminar', ['codigo_admin' => '1234'])
            ->assertOk();

        $this->assertSame(5, (int) $producto->fresh()->stock);
        $this->assertDatabaseMissing('ventas', ['id' => $venta->id]);
        $this->assertDatabaseHas('movimientos_stock', ['producto_id' => $producto->id, 'cantidad' => 2, 'stock_nuevo' => 5]);
    }

    public function test_wrong_code_does_not_delete_or_touch_stock(): void
    {
        $producto = $this->producto('Cancha', 3);
        $venta = $this->venta([], $producto, 2);
        $this->codigoAdmin('1234');

        $this->actingAs($this->admin())
            ->postJson('/ventas/' . $venta->id . '/eliminar', ['codigo_admin' => 'mal'])
            ->assertStatus(401);

        $this->assertSame(3, (int) $producto->fresh()->stock);
        $this->assertDatabaseHas('ventas', ['id' => $venta->id]);
    }

    public function test_ticket_shows_real_company_and_discounted_total(): void
    {
        $venta = $this->venta(['total' => 8, 'total_original' => 10, 'descuento_monto' => 2], $this->producto());

        $this->actingAs($this->admin())->get('/ventas/' . $venta->id . '/ticket-pdf')->assertOk();

        $html = view('ventas.ticket-pdf', [
            'venta' => $venta->load('detalles.producto', 'alquiler'),
            'qrSrc' => null,
            'codigoTicket' => 'X',
            'empresa' => \App\Models\CompanySetting::current(),
        ])->render();

        $this->assertStringNotContainsString('12345678901', $html);
        $this->assertStringContainsString('S/ 8.00', $html);
    }

    public function test_excel_export_works(): void
    {
        $this->venta([], $this->producto());
        $admin = $this->admin();

        ob_start();
        $respuesta = $this->actingAs($admin)->get('/ventas/excel');
        ob_end_clean();
        $respuesta->assertOk();
    }

    private function cajero(array $permisos = ['sales.create', 'sales.charge', 'sales.view']): User
    {
        foreach ($permisos as $permiso) {
            \Spatie\Permission\Models\Permission::findOrCreate($permiso, 'web');
        }
        $user = User::factory()->create();
        $user->givePermissionTo($permisos);
        $this->abrirCaja($user);

        return $user;
    }

    public function test_direct_sale_is_charged_and_counted_without_a_service(): void
    {
        $cajero = $this->cajero();
        $producto = $this->producto('Gaseosa', 3);

        $this->actingAs($cajero)
            ->postJson('/ventas', ['productos' => [['id' => $producto->id, 'cantidad' => 2]], 'monto_pagado' => 20, 'metodo_pago' => 'yape'])
            ->assertOk()
            ->assertJson(['success' => true, 'estado' => 'pagado', 'vuelto' => 10]);

        $venta = Venta::first();
        $this->assertNull($venta->alquiler_id);
        $this->assertSame('pagado', $venta->estado);
        $this->assertSame('yape', $venta->metodo_pago);
        $this->assertSame($cajero->id, (int) $venta->charged_by);
        $this->assertSame(1, (int) $producto->fresh()->stock);
    }

    public function test_direct_sale_enters_the_register_summary(): void
    {
        $admin = $this->admin();
        $this->abrirCaja($admin);
        $producto = $this->producto('Gaseosa', 3);

        $this->actingAs($admin)
            ->postJson('/ventas', ['productos' => [['id' => $producto->id, 'cantidad' => 2]], 'monto_pagado' => 10, 'metodo_pago' => 'yape'])
            ->assertOk();

        $this->actingAs($admin)
            ->get('/caja/cierre')
            ->assertOk()
            ->assertViewHas('resumen', fn ($r) => (float) $r['total_ventas'] === 10.0 && (float) $r['ingresos_yape'] === 10.0);
    }

    public function test_direct_sale_must_be_paid_in_full(): void
    {
        $producto = $this->producto('Gaseosa', 3);

        $this->actingAs($this->cajero())
            ->postJson('/ventas', ['productos' => [['id' => $producto->id, 'cantidad' => 2]], 'monto_pagado' => 9, 'metodo_pago' => 'efectivo'])
            ->assertStatus(422)
            ->assertJson(['error' => 'El monto recibido no cubre el total de la venta.']);

        $this->assertSame(0, Venta::count());
        $this->assertSame(3, (int) $producto->fresh()->stock);
    }

    public function test_direct_sale_requires_a_payment_method(): void
    {
        $this->actingAs($this->cajero())
            ->postJson('/ventas', ['productos' => [['id' => $this->producto()->id, 'cantidad' => 1]], 'monto_pagado' => 5])
            ->assertStatus(422)
            ->assertJson(['error' => 'Indica el método de pago de la venta directa.']);

        $this->assertSame(0, Venta::count());
    }

    public function test_direct_sale_requires_the_charge_permission(): void
    {
        $sinCobro = $this->cajero(['sales.create']);
        $producto = $this->producto();

        $this->actingAs($sinCobro)->get('/ventas/crear')->assertOk()->assertDontSee('value="directa" checked', false);

        $this->actingAs($sinCobro)
            ->postJson('/ventas', ['productos' => [['id' => $producto->id, 'cantidad' => 1]], 'monto_pagado' => 5, 'metodo_pago' => 'efectivo'])
            ->assertForbidden();

        $this->assertSame(0, Venta::count());
    }

    public function test_direct_sale_requires_an_open_register(): void
    {
        $this->actingAs($this->admin())
            ->postJson('/ventas', ['productos' => [['id' => $this->producto()->id, 'cantidad' => 1]], 'monto_pagado' => 5, 'metodo_pago' => 'efectivo'])
            ->assertStatus(423);

        $this->assertSame(0, Venta::count());
    }

    public function test_general_coupon_works_on_a_direct_sale_but_a_targeted_one_does_not(): void
    {
        $general = \App\Models\PromotionCode::create(['code' => 'CINE10', 'name' => 'General', 'discount_type' => 'fixed', 'discount_value' => 2, 'applies_to' => 'both', 'active' => true]);
        \App\Models\PromotionCode::create(['code' => 'SOLODNI', 'name' => 'Personal', 'discount_type' => 'fixed', 'discount_value' => 2, 'applies_to' => 'both', 'active' => true, 'target_dni' => '12345678']);
        $cajero = $this->cajero();
        $producto = $this->producto('Gaseosa', 5);

        $this->actingAs($cajero)
            ->postJson('/ventas', ['productos' => [['id' => $producto->id, 'cantidad' => 1]], 'monto_pagado' => 3, 'metodo_pago' => 'efectivo', 'promotion_code' => 'SOLODNI'])
            ->assertStatus(422);
        $this->assertSame(0, Venta::count());

        $this->actingAs($cajero)
            ->postJson('/ventas', ['productos' => [['id' => $producto->id, 'cantidad' => 1]], 'monto_pagado' => 3, 'metodo_pago' => 'efectivo', 'promotion_code' => 'CINE10'])
            ->assertOk()
            ->assertJson(['estado' => 'pagado']);

        $this->assertSame(3.0, (float) Venta::first()->total);
        $this->assertDatabaseHas('promotion_redemptions', ['promotion_code_id' => $general->id, 'customer_name' => 'Venta directa']);
    }

    public function test_pos_offers_direct_sale_by_default(): void
    {
        $this->actingAs($this->cajero())
            ->get('/ventas/crear')
            ->assertOk()
            ->assertSee('value="directa" checked', false);
    }

    public function test_sale_on_a_service_stays_pending_without_payment(): void
    {
        $cajero = $this->cajero(['sales.create']);
        $producto = $this->producto();
        \Illuminate\Support\Facades\DB::statement('PRAGMA defer_foreign_keys = ON');
        $alquiler = \App\Models\Alquiler::create(['cliente' => 'Ana', 'estado' => 'pendiente', 'pelicula_id' => 1, 'sala_id' => 1, 'hora_entrada' => '10:00:00', 'hora_salida' => '12:00:00']);

        $this->actingAs($cajero)
            ->postJson('/ventas', ['alquiler_id' => $alquiler->id, 'productos' => [['id' => $producto->id, 'cantidad' => 1]]])
            ->assertOk()
            ->assertJson(['estado' => 'pendiente']);

        $this->assertSame($alquiler->id, (int) Venta::first()->alquiler_id);
    }

    private function abrirCaja(User $user): void
    {
        \App\Models\Caja::create([
            'user_id' => $user->id,
            'monto_apertura' => 0,
            'fecha_apertura' => now('America/Lima'),
            'estado' => 'abierta',
        ]);
    }

    private function codigoAdmin(string $codigo): void
    {
        \App\Models\AdminCode::query()->delete();
        \App\Models\AdminCode::create(['code' => $codigo]);
    }
}
