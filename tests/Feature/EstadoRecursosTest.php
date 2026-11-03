<?php

namespace Tests\Feature;

use App\Models\Alquiler;
use App\Models\Caja;
use App\Models\Categoria;
use App\Models\Pelicula;
use App\Models\Sala;
use App\Models\User;
use App\Support\EstadoRecursos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EstadoRecursosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::findOrCreate('super-admin', 'web'));
        Caja::create(['user_id' => $this->admin->id, 'monto_apertura' => 0, 'fecha_apertura' => now('America/Lima'), 'estado' => 'abierta']);
    }

    private function sala(string $estado = 'disponible'): Sala
    {
        return Sala::create(['nombre' => 'S' . uniqid(), 'tipo' => 'Normal', 'capacidad' => 10, 'estado' => $estado]);
    }

    private function pelicula(string $estado = 'disponible'): Pelicula
    {
        return Pelicula::create(['titulo' => 'P' . uniqid(), 'duracion' => 90, 'formato' => 'DVD', 'categoria_id' => $this->categoria()->id, 'estado' => $estado]);
    }

    private function categoria(): Categoria
    {
        return Categoria::firstOrCreate(['nombre' => 'General']);
    }

    private function servicio(Sala $sala, Pelicula $pelicula, array $datos = []): Alquiler
    {
        return Alquiler::create($datos + [
            'cliente' => 'Ana Prueba',
            'pelicula_id' => $pelicula->id,
            'sala_id' => $sala->id,
            'hora_entrada' => '10:00:00',
            'hora_salida' => '12:00:00',
            'precio' => 20,
            'estado' => 'pendiente',
            'user_id' => $this->admin->id,
        ]);
    }

    private function editar(Alquiler $servicio, array $datos)
    {
        return $this->actingAs($this->admin)->put('/alquileres/' . $servicio->id, $datos + [
            'pelicula_id' => $servicio->pelicula_id,
            'sala_id' => $servicio->sala_id,
            'cliente' => $servicio->cliente,
            'hora_entrada' => '10:00',
            'hora_salida' => '12:00',
            'precio' => 20,
        ]);
    }

    public function test_moving_a_service_to_another_room_updates_both_rooms(): void
    {
        $vieja = $this->sala('ocupado');
        $nueva = $this->sala();
        $servicio = $this->servicio($vieja, $this->pelicula('alquilada'));

        $this->editar($servicio, ['sala_id' => $nueva->id])->assertSessionHas('success');

        $this->assertSame('disponible', $vieja->fresh()->estado);
        $this->assertSame('ocupado', $nueva->fresh()->estado);
    }

    public function test_moving_a_service_keeps_the_old_room_busy_if_another_service_uses_it(): void
    {
        $vieja = $this->sala('ocupado');
        $pelicula = $this->pelicula('alquilada');
        $this->servicio($vieja, $pelicula, ['hora_entrada' => '14:00:00', 'hora_salida' => '16:00:00']);
        $servicio = $this->servicio($vieja, $pelicula);

        $this->editar($servicio, ['sala_id' => $this->sala()->id]);

        $this->assertSame('ocupado', $vieja->fresh()->estado);
    }

    public function test_changing_the_movie_updates_both_movies(): void
    {
        $vieja = $this->pelicula('alquilada');
        $nueva = $this->pelicula();
        $servicio = $this->servicio($this->sala('ocupado'), $vieja);

        $this->editar($servicio, ['pelicula_id' => $nueva->id])->assertSessionHas('success');

        $this->assertSame('disponible', $vieja->fresh()->estado);
        $this->assertSame('alquilada', $nueva->fresh()->estado);
    }

    public function test_moving_a_paid_service_does_not_occupy_the_new_room(): void
    {
        $nueva = $this->sala();
        $servicio = $this->servicio($this->sala(), $this->pelicula(), ['estado' => 'pagado']);

        $this->editar($servicio, ['sala_id' => $nueva->id]);

        $this->assertSame('disponible', $nueva->fresh()->estado);
    }

    public function test_editing_records_the_change_in_the_audit_log(): void
    {
        $vieja = $this->sala('ocupado');
        $nueva = $this->sala();
        $servicio = $this->servicio($vieja, $this->pelicula('alquilada'));

        $this->editar($servicio, ['sala_id' => $nueva->id]);

        $log = \App\Models\AuditLog::where('action', 'services.updated')->where('subject_id', $servicio->id)->first();
        $this->assertSame($vieja->id, $log->metadata['sala_anterior']);
        $this->assertSame($nueva->id, $log->metadata['sala_nueva']);
    }

    public function test_room_in_maintenance_stays_in_maintenance(): void
    {
        $sala = $this->sala('mantenimiento');

        EstadoRecursos::sala($sala->id);
        $this->assertSame('mantenimiento', $sala->fresh()->estado);

        $servicio = $this->servicio($sala, $this->pelicula('alquilada'));
        $this->actingAs($this->admin)->postJson('/alquileres/cobrar/' . $servicio->id, ['metodo_pago' => 'yape'])->assertOk();

        $this->assertSame('mantenimiento', $sala->fresh()->estado);
    }

    public function test_charging_frees_the_room_and_movie(): void
    {
        $sala = $this->sala('ocupado');
        $pelicula = $this->pelicula('alquilada');
        $servicio = $this->servicio($sala, $pelicula);

        $this->actingAs($this->admin)->postJson('/alquileres/cobrar/' . $servicio->id, ['metodo_pago' => 'yape'])->assertOk();

        $this->assertSame('disponible', $sala->fresh()->estado);
        $this->assertSame('disponible', $pelicula->fresh()->estado);
    }

    public function test_movie_form_cannot_hide_a_movie_as_rented(): void
    {
        $pelicula = $this->pelicula();

        $this->actingAs($this->admin)
            ->put('/peliculas/' . $pelicula->id, [
                'titulo' => 'Otra',
                'duracion' => 100,
                'formato' => 'DVD',
                'categoria_id' => $pelicula->categoria_id,
                'estado' => 'alquilada',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Otra', $pelicula->fresh()->titulo);
        $this->assertSame('disponible', $pelicula->fresh()->estado);
    }

    public function test_editing_a_movie_in_use_keeps_it_rented(): void
    {
        $pelicula = $this->pelicula('alquilada');
        $this->servicio($this->sala('ocupado'), $pelicula);

        $this->actingAs($this->admin)
            ->put('/peliculas/' . $pelicula->id, [
                'titulo' => 'Otra',
                'duracion' => 100,
                'formato' => 'DVD',
                'categoria_id' => $pelicula->categoria_id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('alquilada', $pelicula->fresh()->estado);
    }

    public function test_new_movie_starts_available_without_choosing_a_state(): void
    {
        $this->actingAs($this->admin)
            ->post('/peliculas', ['titulo' => 'Nueva', 'horas' => 1, 'minutos' => 30, 'formato' => 'DVD', 'categoria_id' => $this->categoria()->id])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('peliculas', ['titulo' => 'Nueva', 'estado' => 'disponible']);
    }

    public function test_movie_forms_no_longer_ask_for_the_state(): void
    {
        $pelicula = $this->pelicula();

        $this->actingAs($this->admin)->get('/peliculas/' . $pelicula->id . '/edit')->assertOk()->assertDontSee('name="estado"', false);
        $this->actingAs($this->admin)->get('/peliculas')->assertOk()->assertDontSee('name="estado"', false);
    }
}
