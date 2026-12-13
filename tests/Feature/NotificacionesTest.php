<?php

namespace Tests\Feature;

use App\Models\Alquiler;
use App\Models\Caja;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Support\TopNotificationCenter;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NotificacionesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-03 15:00:00', 'America/Lima'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));

        return $user;
    }

    private function usuarioCon(array $permisos): User
    {
        foreach ($permisos as $permiso) {
            Permission::findOrCreate($permiso, 'web');
        }
        $user = User::factory()->create();
        $user->givePermissionTo($permisos);

        return $user;
    }

    private function producto(array $datos = []): Producto
    {
        return Producto::create($datos + ['nombre' => 'Cancha', 'precio' => 5, 'stock' => 20]);
    }

    private function servicio(array $datos = []): Alquiler
    {
        DB::statement('PRAGMA defer_foreign_keys = ON');

        return Alquiler::create($datos + ['cliente' => 'Ana', 'pelicula_id' => 1, 'sala_id' => 1, 'hora_entrada' => '14:00:00', 'hora_salida' => '16:00:00', 'precio' => 20, 'estado' => 'pendiente']);
    }

    private function titulos(User $user): array
    {
        return TopNotificationCenter::build($user)['items']->pluck('title')->all();
    }

    public function test_expired_and_soon_to_expire_products_are_included(): void
    {
        $this->producto(['fecha_vencimiento' => '2026-10-01']);
        $this->producto(['fecha_vencimiento' => '2026-11-08']);
        $this->producto(['fecha_vencimiento' => '2027-06-01']);

        $aviso = TopNotificationCenter::build($this->admin());

        $this->assertSame(['Productos vencidos', 'Productos por vencer'], $aviso['items']->pluck('title')->all());
        $this->assertSame(2, $aviso['count']);
        $this->assertTrue($aviso['urgente']);
    }

    public function test_every_old_register_counts_even_if_a_newer_one_is_open(): void
    {
        $user = User::factory()->create();
        Caja::create(['user_id' => $user->id, 'monto_apertura' => 0, 'fecha_apertura' => now('America/Lima')->subHours(30), 'estado' => 'abierta']);
        Caja::create(['user_id' => $this->admin()->id, 'monto_apertura' => 0, 'fecha_apertura' => now('America/Lima')->subHours(1), 'estado' => 'abierta']);

        $item = TopNotificationCenter::build($this->admin())['items']->firstWhere('title', 'Caja abierta demasiado tiempo');

        $this->assertSame(1, $item['count']);
    }

    public function test_service_past_its_time_is_included_but_a_running_one_is_not(): void
    {
        $this->servicio(['hora_entrada' => '12:00:00', 'hora_salida' => '14:00:00']);
        $this->servicio();

        $item = TopNotificationCenter::build($this->admin())['items']->firstWhere('title', 'Tiempo cumplido');

        $this->assertSame(1, $item['count']);
        $this->assertSame(route('alquileres.index', ['estado' => 'pendiente']), $item['url']);
    }

    public function test_pending_sales_count_except_those_on_a_service_in_the_room(): void
    {
        $enSala = $this->servicio();
        $pagado = $this->servicio(['estado' => 'pagado']);
        Venta::create(['alquiler_id' => $enSala->id, 'total' => 5, 'estado' => 'pendiente']);
        Venta::create(['alquiler_id' => $pagado->id, 'total' => 5, 'estado' => 'pendiente']);
        Venta::create(['total' => 5, 'estado' => 'pendiente']);
        Venta::create(['total' => 5, 'estado' => 'pagado']);

        $item = TopNotificationCenter::build($this->admin())['items']->firstWhere('title', 'Ventas por cobrar');

        $this->assertSame(2, $item['count']);
    }

    public function test_urgent_notices_come_first(): void
    {
        $this->producto(['stock' => 1]);
        $this->producto(['fecha_vencimiento' => '2026-10-01']);

        $this->assertSame(['Productos vencidos', 'Stock bajo'], $this->titulos($this->admin()));
    }

    public function test_each_role_sees_only_what_it_can_handle_and_links_it_can_open(): void
    {
        $this->producto(['stock' => 1]);
        $this->servicio(['hora_entrada' => '12:00:00', 'hora_salida' => '14:00:00']);

        $this->assertSame([], $this->titulos($this->usuarioCon(['reports.view'])));
        $this->assertSame(['Tiempo cumplido'], $this->titulos($this->usuarioCon(['services.view'])));

        $almacen = $this->usuarioCon(['products.view']);
        $item = TopNotificationCenter::build($almacen)['items']->firstWhere('title', 'Stock bajo');
        $this->assertSame(route('productos.index'), $item['url']);
        $this->actingAs($almacen)->get($item['url'])->assertOk();
    }

    public function test_bell_shows_count_and_empty_state(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/notificaciones')->assertOk()->assertSee('Todo en orden')->assertDontSee('hp-notification-count');

        $this->producto(['stock' => 1]);

        $this->actingAs($admin)
            ->get('/notificaciones')
            ->assertSee('<span class="hp-notification-count is-aviso">1</span>', false)
            ->assertSee('1 producto necesita reposición.')
            ->assertDontSee('<html', false);
    }

    public function test_bell_is_part_of_the_panel_and_requires_login(): void
    {
        $this->producto(['fecha_vencimiento' => '2026-10-01']);

        $this->actingAs($this->admin())->get('/profile')->assertSee('Productos vencidos')->assertSee(route('notificaciones.panel'), false);

        auth()->logout();
        $this->get('/notificaciones')->assertRedirect(route('login'));
    }

    public function test_big_counts_are_capped_in_the_badge(): void
    {
        foreach (range(1, 100) as $indice) {
            $this->producto(['nombre' => 'P' . $indice, 'stock' => 1]);
        }

        $this->actingAs($this->admin())->get('/notificaciones')->assertSee('>99+<', false);
    }

    public function test_sidebar_knows_the_register_of_the_logged_in_user(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/profile')->assertSee('Apertura de caja');

        Caja::create(['user_id' => $admin->id, 'monto_apertura' => 0, 'fecha_apertura' => now('America/Lima'), 'estado' => 'abierta']);

        $this->actingAs($admin)->get('/profile')->assertSee('Cierre de caja')->assertDontSee('Apertura de caja');
    }
}
