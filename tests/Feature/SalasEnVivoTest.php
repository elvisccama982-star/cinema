<?php

namespace Tests\Feature;

use App\Models\Alquiler;
use App\Models\Caja;
use App\Models\Categoria;
use App\Models\Pelicula;
use App\Models\Producto;
use App\Models\Sala;
use App\Models\User;
use App\Models\Venta;
use App\Support\SalasEnVivo;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SalasEnVivoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-03 15:00:00', 'America/Lima'));
        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::findOrCreate('super-admin', 'web'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function sala(string $nombre = '5', string $estado = 'disponible'): Sala
    {
        return Sala::create(['nombre' => $nombre, 'tipo' => 'Normal', 'capacidad' => 2, 'estado' => $estado]);
    }

    private function pelicula(): Pelicula
    {
        $categoria = Categoria::firstOrCreate(['nombre' => 'General']);

        return Pelicula::create(['titulo' => 'Película ' . uniqid(), 'duracion' => 90, 'formato' => 'DVD', 'categoria_id' => $categoria->id, 'estado' => 'alquilada']);
    }

    private function servicio(Sala $sala, string $entrada, string $salida, array $datos = []): Alquiler
    {
        return Alquiler::create($datos + [
            'cliente' => 'Ana Prueba',
            'pelicula_id' => $this->pelicula()->id,
            'sala_id' => $sala->id,
            'hora_entrada' => $entrada,
            'hora_salida' => $salida,
            'precio' => 20,
            'estado' => 'pendiente',
            'user_id' => $this->admin->id,
        ]);
    }

    private function tarjeta(Sala $sala): array
    {
        return collect(SalasEnVivo::tablero()['salas'])->firstWhere('id', $sala->id);
    }

    public function test_phase_follows_the_clock(): void
    {
        $sala = $this->sala();

        $casos = [
            ['16:00:00', '18:00:00', 'programada'],
            ['14:00:00', '16:00:00', 'en_sala'],
            ['14:00:00', '15:10:00', 'por_terminar'],
            ['12:00:00', '14:59:00', 'excedida'],
        ];

        foreach ($casos as [$entrada, $salida, $esperada]) {
            $servicio = $this->servicio($sala, $entrada, $salida);
            $this->assertSame($esperada, SalasEnVivo::fase($servicio, now()), "$entrada - $salida");
            $servicio->delete();
        }
    }

    public function test_show_crossing_midnight_is_still_running(): void
    {
        $sala = $this->sala();
        Carbon::setTestNow(Carbon::parse('2026-11-03 23:00:00', 'America/Lima'));
        $servicio = $this->servicio($sala, '22:00:00', '01:00:00');

        Carbon::setTestNow(Carbon::parse('2026-11-04 00:30:00', 'America/Lima'));

        $this->assertSame('en_sala', SalasEnVivo::fase($servicio, now()));
    }

    public function test_service_created_before_midnight_for_after_midnight_is_upcoming(): void
    {
        $sala = $this->sala();
        Carbon::setTestNow(Carbon::parse('2026-11-03 23:50:00', 'America/Lima'));
        $servicio = $this->servicio($sala, '00:10:00', '02:00:00');

        $this->assertSame('programada', SalasEnVivo::fase($servicio, now()));
    }

    public function test_service_created_just_after_its_start_is_running(): void
    {
        $sala = $this->sala();
        Carbon::setTestNow(Carbon::parse('2026-11-04 00:03:00', 'America/Lima'));
        $servicio = $this->servicio($sala, '00:00:00', '02:01:00');

        $this->assertSame('en_sala', SalasEnVivo::fase($servicio, now()));
    }

    public function test_room_states_without_a_service(): void
    {
        $this->assertSame('libre', $this->tarjeta($this->sala('1'))['fase']);
        $this->assertSame('mantenimiento', $this->tarjeta($this->sala('2', 'mantenimiento'))['fase']);
        $this->assertSame('revisar', $this->tarjeta($this->sala('3', 'ocupado'))['fase']);
    }

    public function test_paid_and_cancelled_services_leave_the_room_free(): void
    {
        $sala = $this->sala();
        $this->servicio($sala, '14:00:00', '16:00:00', ['estado' => 'pagado']);
        $this->servicio($sala, '14:00:00', '16:00:00', ['estado' => 'cancelado']);

        $this->assertSame('libre', $this->tarjeta($sala)['fase']);
    }

    public function test_running_service_is_shown_before_a_later_one(): void
    {
        $sala = $this->sala();
        $this->servicio($sala, '18:00:00', '20:00:00', ['cliente' => 'Luego']);
        $this->servicio($sala, '14:00:00', '16:00:00', ['cliente' => 'Ahora']);

        $tarjeta = $this->tarjeta($sala);

        $this->assertSame('Ahora', $tarjeta['servicio']['cliente']);
        $this->assertSame(1, $tarjeta['mas']);
    }

    public function test_total_adds_only_pending_products(): void
    {
        $sala = $this->sala();
        $servicio = $this->servicio($sala, '14:00:00', '16:00:00');
        Venta::create(['alquiler_id' => $servicio->id, 'total' => 5, 'estado' => 'pendiente']);
        Venta::create(['alquiler_id' => $servicio->id, 'total' => 7, 'estado' => 'pagado']);

        $datos = $this->tarjeta($sala)['servicio'];

        $this->assertSame(5.0, $datos['consumo']);
        $this->assertSame(25.0, $datos['total']);
    }

    public function test_birthday_in_use_is_shown_until_finished(): void
    {
        $sala = $this->sala('7', 'ocupado');
        $this->servicio($sala, '14:00:00', '16:00:00', ['estado' => 'pagado', 'is_cumple' => true, 'precio' => 0]);

        $this->assertSame('cumple', $this->tarjeta($sala)['fase']);

        $sala->update(['estado' => 'disponible']);
        $this->assertSame('libre', $this->tarjeta($sala)['fase']);
    }

    public function test_rooms_are_in_natural_order(): void
    {
        foreach (['10', '2', '1'] as $nombre) {
            $this->sala($nombre);
        }

        $this->assertSame(['1', '2', '10'], collect(SalasEnVivo::tablero()['salas'])->pluck('nombre')->all());
    }
}
