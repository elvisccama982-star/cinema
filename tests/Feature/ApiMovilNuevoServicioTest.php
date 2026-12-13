<?php

namespace Tests\Feature;

use App\Models\Alquiler;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Pelicula;
use App\Models\PromotionCode;
use App\Models\Sala;
use App\Models\User;
use App\Support\MobileTokenManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Registrar un servicio desde la app con las mismas reglas que la web. */
class ApiMovilNuevoServicioTest extends TestCase
{
    use RefreshDatabase;

    private Pelicula $pelicula;

    private Sala $sala;

    private function cabecera(): array
    {
        $user = User::factory()->create();
        foreach (['services.create', 'services.view', 'cash.open', 'cash.view'] as $permiso) {
            $user->givePermissionTo(Permission::findOrCreate($permiso, 'web'));
        }
        [$token] = MobileTokenManager::issue($user, ['device_name' => 'cel', 'platform' => 'android', 'actor' => $user]);
        $categoria = Categoria::create(['nombre' => 'ACCION']);
        $this->pelicula = Pelicula::query()->forceCreate(['titulo' => 'Avatar', 'duracion' => 120, 'formato' => 'HD', 'categoria_id' => $categoria->id, 'estado' => 'disponible']);
        $this->sala = Sala::query()->forceCreate(['nombre' => '3', 'capacidad' => 2, 'tipo' => 'VIP', 'estado' => 'disponible']);

        return ['Authorization' => 'Bearer ' . $token];
    }

    private function datos(array $extra = []): array
    {
        return $extra + [
            'pelicula_id' => $this->pelicula->id, 'sala_id' => $this->sala->id, 'cliente' => 'Ana Torres',
            'hora_entrada' => '14:00', 'hora_salida' => '16:00', 'precio' => 20,
        ];
    }

    public function test_needs_an_open_cash_register(): void
    {
        $h = $this->cabecera();

        $this->getJson('/api/mobile/alquileres/preparar', $h)->assertOk()->assertJsonPath('data.caja_abierta', false);
        $this->postJson('/api/mobile/alquileres', $this->datos(), $h)->assertStatus(423);
        $this->assertSame(0, Alquiler::count());
    }

    public function test_creates_service_with_web_rules(): void
    {
        $h = $this->cabecera();
        $this->postJson('/api/mobile/caja/abrir', ['monto_apertura' => 50], $h)->assertCreated();

        $this->getJson('/api/mobile/alquileres/preparar', $h)->assertOk()->assertJsonPath('data.caja_abierta', true)->assertJsonPath('data.salas.0.tipo', 'VIP');

        $this->postJson('/api/mobile/alquileres', $this->datos(['hora_entrada' => '23:00', 'hora_salida' => '01:00']), $h)
            ->assertCreated()
            ->assertJsonPath('data.cliente', 'Ana Torres')
            ->assertJsonPath('data.sala_tipo', 'VIP')
            ->assertJsonPath('data.estado', 'pendiente');

        $this->assertDatabaseHas('audit_logs', ['action' => 'services.created']);
        $this->assertSame('alquilada', $this->pelicula->fresh()->estado);

        // La misma sala no se puede dar dos veces en el mismo horario
        $this->postJson('/api/mobile/alquileres', $this->datos(['hora_entrada' => '23:30', 'hora_salida' => '00:30']), $h)->assertStatus(422);
    }

    public function test_coupon_and_loyalty(): void
    {
        $h = $this->cabecera();
        $this->postJson('/api/mobile/caja/abrir', ['monto_apertura' => 50], $h)->assertCreated();
        PromotionCode::create(['code' => 'CINE5', 'name' => 'Cinco soles', 'discount_type' => 'fixed', 'discount_value' => 5, 'applies_to' => 'services', 'active' => true]);
        $cliente = Cliente::create(['dni' => '12345678', 'nombre' => 'ANA', 'nombre_completo' => 'ANA TORRES', 'email' => 'ana@cliente.local']);

        $this->postJson('/api/mobile/alquileres', $this->datos(['cliente_id' => $cliente->id, 'use_loyalty_reward' => true]), $h)->assertStatus(422);

        $this->postJson('/api/mobile/alquileres', $this->datos(['cliente_id' => $cliente->id, 'promotion_code' => 'cine5']), $h)
            ->assertCreated()
            ->assertJsonPath('data.precio', 15);
        $this->assertDatabaseHas('alquileres', ['descuento_codigo' => 'CINE5', 'precio_original' => 20]);
    }

    public function test_client_lookup_includes_loyalty(): void
    {
        $h = $this->cabecera();
        Cliente::create(['dni' => '12345678', 'nombre' => 'ANA', 'nombre_completo' => 'ANA TORRES', 'email' => 'ana@cliente.local', 'telefono' => '987654321']);

        $this->postJson('/api/mobile/alquileres/cliente', ['dni' => '12345678'], $h)
            ->assertOk()
            ->assertJsonPath('data.nombre_completo', 'ANA TORRES')
            ->assertJsonPath('data.telefono', '987654321')
            ->assertJsonPath('data.fidelidad.paid_visits', 0);
    }
}
