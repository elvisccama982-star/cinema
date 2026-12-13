<?php

namespace Tests\Feature;

use App\Models\Alquiler;
use App\Models\Categoria;
use App\Models\Pelicula;
use App\Models\Sala;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SalaEditarTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::findOrCreate('super-admin', 'web'));
    }

    private function sala(array $datos = []): Sala
    {
        return Sala::query()->forceCreate($datos + ['nombre' => '5', 'capacidad' => 2, 'tipo' => 'Normal', 'estado' => 'disponible']);
    }

    private function servicioEnCurso(Sala $sala): void
    {
        $categoria = Categoria::create(['nombre' => 'ACCION']);
        $pelicula = Pelicula::create(['titulo' => 'Matrix', 'duracion' => 120, 'formato' => 'BLU-RAY', 'categoria_id' => $categoria->id, 'estado' => 'alquilada']);
        Alquiler::create(['cliente' => 'Ana', 'pelicula_id' => $pelicula->id, 'sala_id' => $sala->id, 'hora_entrada' => '14:00:00', 'hora_salida' => '16:00:00', 'precio' => 20, 'estado' => 'pendiente']);
    }

    public function test_edit_page_shows_room_summary(): void
    {
        $sala = $this->sala();

        $this->actingAs($this->admin)->get(route('salas.edit', $sala))
            ->assertOk()
            ->assertSee('Editar Sala 5')
            ->assertSee('Ingresos cobrados');
    }

    public function test_occupied_cannot_be_forced_without_a_service(): void
    {
        $sala = $this->sala();

        $this->actingAs($this->admin)->put(route('salas.update', $sala), ['nombre' => 'VIP A', 'capacidad' => 6, 'tipo' => 'VIP', 'estado' => 'ocupado'])
            ->assertRedirect(route('salas.index'));

        $this->assertDatabaseHas('salas', ['id' => $sala->id, 'nombre' => 'VIP A', 'capacidad' => 6, 'tipo' => 'VIP', 'estado' => 'disponible']);
    }

    public function test_room_with_a_service_in_progress_stays_occupied(): void
    {
        $sala = $this->sala(['estado' => 'ocupado']);
        $this->servicioEnCurso($sala);

        $this->actingAs($this->admin)->put(route('salas.update', $sala), ['nombre' => '5', 'capacidad' => 4, 'tipo' => 'Normal', 'estado' => 'disponible']);

        $this->assertDatabaseHas('salas', ['id' => $sala->id, 'capacidad' => 4, 'estado' => 'ocupado']);
    }

    public function test_maintenance_is_kept(): void
    {
        $sala = $this->sala();

        $this->actingAs($this->admin)->put(route('salas.update', $sala), ['nombre' => '5', 'capacidad' => 2, 'tipo' => 'Normal', 'estado' => 'mantenimiento']);

        $this->assertDatabaseHas('salas', ['id' => $sala->id, 'estado' => 'mantenimiento']);
    }
}
