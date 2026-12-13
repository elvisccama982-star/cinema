<?php

namespace Tests\Feature;

use App\Models\AdminCode;
use App\Models\Alquiler;
use App\Models\Cliente;
use App\Models\Pelicula;
use App\Models\PromotionCode;
use App\Models\Sala;
use App\Models\User;
use App\Support\MobileTokenManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Clientes y promociones desde la app de Android. */
class ApiMovilClientesTest extends TestCase
{
    use RefreshDatabase;

    private function cabecera(array $permisos): array
    {
        $user = User::factory()->create();
        foreach ($permisos as $permiso) {
            $user->givePermissionTo(Permission::findOrCreate($permiso, 'web'));
        }
        [$token] = MobileTokenManager::issue($user, ['device_name' => 'cel', 'platform' => 'android', 'actor' => $user]);

        return ['Authorization' => 'Bearer ' . $token];
    }

    private function cliente(string $nombre, array $datos = []): Cliente
    {
        static $n = 0;
        $n++;

        return Cliente::create($datos + ['nombre' => $nombre, 'nombre_completo' => $nombre, 'email' => "c$n@cliente.local", 'telefono' => '90000000' . $n]);
    }

    public function test_list_filters_and_stats(): void
    {
        $this->cliente('ANA TORRES', ['dni' => '12345678', 'fecha_nacimiento' => now('America/Lima')->subYears(20)]);
        $this->cliente('LUIS PEREZ');

        $h = $this->cabecera(['clients.view']);
        $this->getJson('/api/mobile/clientes', $h)
            ->assertOk()
            ->assertJsonPath('estadisticas.total', 2)
            ->assertJsonPath('estadisticas.cumple_hoy', 1)
            ->assertJsonCount(2, 'data.data');

        $this->getJson('/api/mobile/clientes?filtro=cumple_hoy', $h)
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.nombre', 'ANA TORRES')
            ->assertJsonPath('data.data.0.cumple_hoy', true);

        $this->getJson('/api/mobile/clientes?search=perez', $h)->assertJsonCount(1, 'data.data');
    }

    public function test_profile_includes_metrics_and_history(): void
    {
        $cliente = $this->cliente('ANA TORRES');
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Acción', 'created_at' => now(), 'updated_at' => now()]);
        $pelicula = Pelicula::query()->forceCreate(['titulo' => 'Avatar', 'duracion' => 120, 'formato' => 'HD', 'categoria_id' => $categoria, 'estado' => 'disponible']);
        $sala = Sala::query()->forceCreate(['nombre' => '3', 'capacidad' => 2, 'tipo' => 'VIP', 'estado' => 'disponible']);
        Alquiler::query()->forceCreate(['pelicula_id' => $pelicula->id, 'sala_id' => $sala->id, 'cliente_id' => $cliente->id, 'cliente' => 'ANA TORRES', 'hora_entrada' => '14:00', 'hora_salida' => '16:00', 'precio' => 20, 'estado' => 'pagado']);

        $this->getJson("/api/mobile/clientes/{$cliente->id}", $this->cabecera(['clients.view']))
            ->assertOk()
            ->assertJsonPath('data.cliente.nombre', 'ANA TORRES')
            ->assertJsonPath('data.cliente.email', null)
            ->assertJsonPath('data.metricas.total_servicios', 1)
            ->assertJsonPath('data.servicios.0.pelicula', 'Avatar')
            ->assertJsonPath('data.fidelidad.paid_visits', 1);
    }

    public function test_create_and_update_with_web_rules(): void
    {
        $h = $this->cabecera(['clients.create', 'clients.edit']);

        $id = $this->postJson('/api/mobile/clientes', ['dni' => '1234-5678', 'nombre_completo' => '  maria   lopez ', 'telefono' => '987 654 321'], $h)
            ->assertCreated()
            ->assertJsonPath('data.nombre', 'MARIA LOPEZ')
            ->assertJsonPath('data.dni', '12345678')
            ->assertJsonPath('data.whatsapp', 'https://wa.me/51987654321')
            ->json('data.id');

        $this->postJson('/api/mobile/clientes', ['dni' => '12345678', 'nombre_completo' => 'Otra'], $h)->assertStatus(422);

        $this->putJson("/api/mobile/clientes/$id", ['dni' => '12345678', 'nombre_completo' => 'María López', 'email' => 'MARIA@correo.pe'], $h)
            ->assertOk()
            ->assertJsonPath('data.email', 'maria@correo.pe');
    }

    public function test_delete_and_merge_need_the_admin_code(): void
    {
        AdminCode::create(['code' => '1234']);
        $a = $this->cliente('ANA TORRES');
        $b = $this->cliente('ANA TORRES', ['dni' => '87654321']);
        $h = $this->cabecera(['clients.delete']);

        $this->postJson("/api/mobile/clientes/{$a->id}/fusionar", ['target_client_id' => $b->id, 'codigo_admin' => 'mal', 'observacion_seguridad' => 'Ficha repetida'], $h)->assertStatus(422);
        $this->assertDatabaseHas('clientes', ['id' => $a->id]);

        $this->postJson("/api/mobile/clientes/{$a->id}/fusionar", ['target_client_id' => $b->id, 'codigo_admin' => '1234', 'observacion_seguridad' => 'Ficha repetida'], $h)
            ->assertOk()
            ->assertJsonPath('data.id', $b->id);
        $this->assertDatabaseMissing('clientes', ['id' => $a->id]);

        $this->deleteJson("/api/mobile/clientes/{$b->id}", ['codigo_admin' => '1234', 'observacion_seguridad' => 'Prueba de borrado'], $h)->assertOk();
        $this->assertDatabaseMissing('clientes', ['id' => $b->id]);
    }

    public function test_report(): void
    {
        $this->cliente('ANA TORRES');
        $this->cliente('ANA TORRES');

        $this->getJson('/api/mobile/clientes/reporte', $this->cabecera(['clients.report']))
            ->assertOk()
            ->assertJsonPath('data.resumen.total', 2)
            ->assertJsonPath('data.duplicados.0.tipo', 'nombre')
            ->assertJsonCount(2, 'data.duplicados.0.clientes');
    }

    public function test_promotions_crud_and_validation(): void
    {
        AdminCode::create(['code' => '1234']);
        $h = $this->cabecera(['promotions.view', 'promotions.create', 'promotions.edit', 'promotions.delete', 'promotions.apply']);

        $id = $this->postJson('/api/mobile/promociones', ['code' => 'cine 10', 'name' => 'Diez', 'discount_type' => 'percentage', 'discount_value' => 10, 'applies_to' => 'services'], $h)
            ->assertStatus(422)
            ->json('id');
        $id = $this->postJson('/api/mobile/promociones', ['code' => 'cine10', 'name' => 'Diez por ciento', 'discount_type' => 'percentage', 'discount_value' => 10, 'applies_to' => 'services'], $h)
            ->assertCreated()
            ->assertJsonPath('data.codigo', 'CINE10')
            ->assertJsonPath('data.estado', 'active')
            ->json('data.id');

        $this->getJson('/api/mobile/promociones?status=active', $h)->assertOk()->assertJsonPath('estadisticas.active', 1)->assertJsonCount(1, 'data.data');

        $this->getJson('/api/mobile/promociones/validar?code=CINE10&applies_to=services&amount=20', $h)
            ->assertOk()
            ->assertJsonPath('data.final_amount', 18);

        $this->putJson("/api/mobile/promociones/$id", ['code' => 'CINE10', 'name' => 'Diez', 'discount_type' => 'fixed', 'discount_value' => 5, 'applies_to' => 'both', 'active' => false], $h)
            ->assertOk()
            ->assertJsonPath('data.estado', 'inactive');

        $this->deleteJson("/api/mobile/promociones/$id", ['codigo_admin' => '1234', 'observacion_seguridad' => 'Ya no se usa'], $h)->assertOk();
        $this->assertSame(0, PromotionCode::count());
    }

    public function test_permissions(): void
    {
        $h = $this->cabecera(['movies.view']);
        $this->getJson('/api/mobile/clientes', $h)->assertForbidden();
        $this->getJson('/api/mobile/promociones', $h)->assertForbidden();
        $this->getJson('/api/mobile/clientes/reporte', $h)->assertForbidden();
    }
}
