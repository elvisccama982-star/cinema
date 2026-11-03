<?php

namespace Tests\Feature;

use App\Models\Alquiler;
use App\Models\Caja;
use App\Models\CompanySetting;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaDetalle;
use App\Support\TicketPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TicketsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget('company_settings.current');
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));

        return $user;
    }

    private function empresa(array $datos): void
    {
        $empresa = CompanySetting::current();
        $empresa->fill($datos)->save();
        $empresa->clearCache();
    }

    private function servicio(array $datos = []): Alquiler
    {
        DB::statement('PRAGMA defer_foreign_keys = ON');

        $id = DB::table('alquileres')->insertGetId($datos + [
            'pelicula_id' => 999,
            'sala_id' => 999,
            'hora_entrada' => '2026-05-01 18:00:00',
            'hora_salida' => '2026-05-01 20:00:00',
            'precio' => 10,
            'cliente' => 'Ana',
            'metodo_pago' => 'yape',
            'estado' => 'pagado',
            'created_at' => '2026-05-01 18:00:00',
            'updated_at' => '2026-05-01 18:00:00',
        ]);

        return Alquiler::findOrFail($id);
    }

    private function htmlServicio(Alquiler $alquiler): string
    {
        return view('alquileres.ticket_pdf', [
            'alquiler' => $alquiler->load('pelicula', 'sala'),
            'qrSrc' => null,
            'codigo' => 'X',
            'metodoPago' => 'efectivo',
        ])->render();
    }

    public function test_service_ticket_is_generated_without_external_services(): void
    {
        Http::preventStrayRequests();

        $this->actingAs($this->admin())
            ->get('/alquileres/ticket/' . $this->servicio()->id)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_cash_ticket_is_generated(): void
    {
        $user = $this->admin();
        $caja = Caja::create([
            'user_id' => $user->id,
            'monto_apertura' => 0,
            'fecha_apertura' => now('America/Lima'),
            'estado' => 'abierta',
        ]);

        $this->actingAs($user)
            ->get('/caja/ticket/' . $caja->id . '/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_tickets_use_the_company_data(): void
    {
        $this->empresa(['trade_name' => 'Cine Prueba', 'ruc' => '20123456789', 'address' => 'Av. Real 1', 'phone' => '987654321']);

        $html = $this->htmlServicio($this->servicio());

        $this->assertStringContainsString('CINE PRUEBA', $html);
        $this->assertStringContainsString('20123456789', $html);
        $this->assertStringContainsString('Av. Real 1', $html);
        $this->assertStringNotContainsString('CINESTACION', $html);
    }

    public function test_framework_default_name_is_not_printed(): void
    {
        $this->empresa(['company_name' => 'Laravel', 'trade_name' => 'Laravel']);

        $this->assertSame('CineEstación', CompanySetting::current()->display_name);
    }

    public function test_service_ticket_keeps_its_original_date_when_reprinted(): void
    {
        $this->assertStringContainsString('01/05/2026 18:00', $this->htmlServicio($this->servicio()));
    }

    public function test_entry_and_exit_only_show_the_time(): void
    {
        // Estas columnas pueden guardar solo la hora: no se debe inventar la fecha de hoy
        $html = $this->htmlServicio($this->servicio(['hora_entrada' => '18:30:00', 'hora_salida' => '20:30:00']));

        $this->assertStringContainsString('06:30 PM', $html);
        $this->assertStringContainsString('08:30 PM', $html);
        $this->assertStringNotContainsString(now('America/Lima')->format('d/m/Y'), $html);
    }

    public function test_removed_product_ticket_route_does_not_exist(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('productos.ticket'));
    }

    public function test_service_ticket_shows_the_discount(): void
    {
        $html = $this->htmlServicio($this->servicio(['precio' => 8, 'precio_original' => 10, 'descuento_monto' => 2, 'descuento_codigo' => 'PROMO']));

        $this->assertStringContainsString('PROMO', $html);
        $this->assertStringContainsString('S/ 8.00', $html);
    }

    public function test_birthday_flag_is_free_even_with_another_method(): void
    {
        $html = $this->htmlServicio($this->servicio(['is_cumple' => 1, 'metodo_pago' => 'efectivo', 'precio' => 10]));

        $this->assertStringContainsString('S/ 0.00', $html);
        $this->assertStringContainsString('Cortesía', $html);
    }

    public function test_long_ticket_stays_on_a_single_strip(): void
    {
        $venta = Venta::create(['total' => 10, 'estado' => 'pagado']);
        foreach (range(1, 70) as $i) {
            $producto = Producto::create(['nombre' => 'Producto ' . $i, 'precio' => 1, 'stock' => 1]);
            VentaDetalle::create(['venta_id' => $venta->id, 'producto_id' => $producto->id, 'cantidad' => 1, 'precio_unitario' => 1, 'subtotal' => 1]);
        }

        $pdf = TicketPdf::crear('ventas.ticket-pdf', [
            'venta' => $venta->load('detalles.producto', 'alquiler'),
            'qrSrc' => null,
            'codigoTicket' => 'X',
        ], 600);

        $this->assertSame(1, $pdf->getDomPDF()->getCanvas()->get_page_count());
    }
}
