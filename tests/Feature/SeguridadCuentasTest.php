<?php

namespace Tests\Feature;

use App\Http\Controllers\ReniecSettingsController;
use App\Models\Cliente;
use App\Models\PromotionCode;
use App\Models\User;
use App\Support\BloqueoIngreso;
use App\Support\EnlaceExterno;
use App\Support\MobileTokenManager;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SeguridadCuentasTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Request::setTrustedHosts([]);

        parent::tearDown();
    }

    private function intentar(string $usuario, string $clave, string $ip = '10.0.0.1')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from('/login')
            ->post('/login', ['username' => $usuario, 'password' => $clave]);
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));

        return $user;
    }

    // ---------- Límites separados ----------

    public function test_using_the_public_api_does_not_use_up_the_mobile_login_limit(): void
    {
        foreach (range(1, 15) as $i) {
            $this->getJson('/api/productos-api')->assertOk();
        }

        $this->postJson('/api/mobile/auth/login', ['login' => 'nadie', 'password' => 'mala', 'device_name' => 'cel'])
            ->assertStatus(422);
    }

    // ---------- Bloqueo ----------

    public function test_a_stranger_cannot_lock_the_real_user_out(): void
    {
        $user = User::factory()->create(['username' => 'jefe']);

        foreach (range(1, BloqueoIngreso::INTENTOS_POR_CONEXION) as $i) {
            $this->intentar('jefe', 'mala', '10.0.0.66');
        }

        // Quien fallaba queda frenado aunque ahora acierte la clave
        $this->intentar('jefe', 'password', '10.0.0.66')->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->assertNull($user->fresh()->locked_at);

        // La persona real entra desde su conexión
        $this->intentar('jefe', 'password', '10.0.0.5');
        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, (int) $user->fresh()->failed_login_attempts);
    }

    public function test_connection_block_ends_by_itself(): void
    {
        $user = User::factory()->create(['username' => 'jefe']);

        foreach (range(1, BloqueoIngreso::INTENTOS_POR_CONEXION) as $i) {
            $this->intentar('jefe', 'mala');
        }

        $this->travel(BloqueoIngreso::MINUTOS_CONEXION + 1)->minutes();

        $this->intentar('jefe', 'password');
        $this->assertAuthenticatedAs($user);
    }

    public function test_many_failures_from_many_connections_lock_the_account_for_a_while(): void
    {
        $user = User::factory()->create(['username' => 'jefe']);

        foreach (range(1, BloqueoIngreso::FALLOS_PARA_BLOQUEAR_CUENTA) as $i) {
            $this->intentar('jefe', 'mala', '10.0.1.' . $i);
        }

        $this->assertTrue($user->fresh()->estaBloqueado());
        $this->assertSame(1, User::bloqueados()->count());

        $this->intentar('jefe', 'password', '10.0.2.1');
        $this->assertGuest();

        $this->travel(BloqueoIngreso::MINUTOS_CUENTA + 1)->minutes();

        $this->assertFalse($user->fresh()->estaBloqueado());
        $this->assertSame(0, User::bloqueados()->count());

        $this->intentar('jefe', 'password', '10.0.2.1');
        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->fresh()->locked_at);
    }

    public function test_mobile_login_follows_the_same_rules(): void
    {
        $user = User::factory()->create(['username' => 'jefe']);
        $datos = ['login' => 'jefe', 'device_name' => 'cel'];

        foreach (range(1, BloqueoIngreso::INTENTOS_POR_CONEXION) as $i) {
            $this->postJson('/api/mobile/auth/login', $datos + ['password' => 'mala'])->assertStatus(422);
        }

        $this->postJson('/api/mobile/auth/login', $datos + ['password' => 'password'])->assertStatus(429);
        $this->assertNull($user->fresh()->locked_at);
    }

    // ---------- Enlace de recuperación ----------

    public function test_reset_link_ignores_the_host_sent_by_the_client(): void
    {
        config(['app.url' => 'https://cine.test']);
        Notification::fake();
        $user = User::factory()->create();

        $this->post('http://sitio-del-atacante.test/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notificacion) use ($user) {
            return str_starts_with($notificacion->toMail($user)->actionUrl, 'https://cine.test/reset-password/');
        });
    }

    public function test_production_rejects_unknown_hosts(): void
    {
        config(['app.url' => 'https://cine.test']);
        $this->app['env'] = 'production';

        $this->get('https://sitio-del-atacante.test/login')->assertStatus(400);

        Request::setTrustedHosts([]);

        $this->get('https://cine.test/login')->assertOk();
    }

    // ---------- Accesos al cambiar la clave ----------

    public function test_password_change_closes_other_access(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        [$tokenRobado] = MobileTokenManager::issue($user, ['device_name' => 'cel', 'platform' => 'android', 'actor' => $user]);
        DB::table('sessions')->insert(['id' => 'sesion-robada', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        DB::table('sessions')->insert(['id' => 'de-otra-persona', 'user_id' => User::factory()->create()->id, 'payload' => '', 'last_activity' => time()]);
        $recordarme = $user->remember_token;

        $this->post('/reset-password', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'NuevaClave123!',
            'password_confirmation' => 'NuevaClave123!',
        ])->assertSessionHasNoErrors();

        $this->getJson('/api/mobile/me', ['Authorization' => 'Bearer ' . $tokenRobado])->assertUnauthorized();
        $this->assertFalse(DB::table('sessions')->where('id', 'sesion-robada')->exists());
        $this->assertTrue(DB::table('sessions')->where('id', 'de-otra-persona')->exists());
        $this->assertNotSame($recordarme, $user->fresh()->remember_token);
    }

    public function test_other_profile_changes_keep_access(): void
    {
        $user = User::factory()->create();
        [$token] = MobileTokenManager::issue($user, ['device_name' => 'cel', 'platform' => 'android', 'actor' => $user]);

        $user->update(['name' => 'Otro nombre']);

        $this->getJson('/api/mobile/me', ['Authorization' => 'Bearer ' . $token])->assertOk();
    }

    public function test_mobile_temporary_password_must_be_changed_first(): void
    {
        $user = User::factory()->create(['force_password_change' => true]);
        $user->givePermissionTo(Permission::findOrCreate('movies.view', 'web'));
        [$token] = MobileTokenManager::issue($user, ['device_name' => 'cel', 'platform' => 'android', 'actor' => $user]);
        $cabecera = ['Authorization' => 'Bearer ' . $token];

        $this->getJson('/api/mobile/peliculas', $cabecera)->assertForbidden()->assertJsonPath('password_change_required', true);
        $this->getJson('/api/mobile/me', $cabecera)->assertOk();

        $this->putJson('/api/mobile/password', ['current_password' => 'password', 'password' => 'NuevaClave123!', 'password_confirmation' => 'NuevaClave123!'], $cabecera)->assertOk();

        $this->getJson('/api/mobile/peliculas', $cabecera)->assertOk();
    }

    // ---------- Portal ----------

    public function test_portal_hides_personal_codes_only(): void
    {
        $cliente = Cliente::query()->forceCreate(['dni' => '12345678', 'nombre' => 'Ana', 'nombre_completo' => 'ANA QUISPE', 'telefono' => '999999999', 'email' => 'ana@cine.test']);
        $promo = ['discount_type' => 'percent', 'discount_value' => 50, 'applies_to' => 'all', 'active' => true];
        PromotionCode::query()->forceCreate($promo + ['code' => 'PERSONAL50', 'name' => 'Para Ana', 'target_cliente_id' => $cliente->id]);
        PromotionCode::query()->forceCreate($promo + ['code' => 'PARATODOS', 'name' => 'General']);

        $this->post('/portal-cliente', ['dni' => '12345678'])
            ->assertOk()
            ->assertSee('Para Ana')
            ->assertSee('Pídela en caja con tu DNI')
            ->assertDontSee('PERSONAL50')
            ->assertSee('PARATODOS');
    }

    // ---------- Pantalla de DNI ----------

    public function test_dni_settings_reject_values_that_would_alter_the_env_file(): void
    {
        $antes = md5_file(base_path('.env'));
        $admin = $this->superAdmin();

        $this->actingAs($admin)->from('/configuracion/reniec')
            ->put('/configuracion/reniec', ['base_url' => 'https://api.perudevs.com/api/v1', 'timeout' => 10, 'token' => "x\\\"\nAPP_DEBUG=true\n#"])
            ->assertSessionHasErrors('token');
        $this->actingAs($admin)->from('/configuracion/reniec')
            ->put('/configuracion/reniec', ['base_url' => 'https://api.perudevs.com/"x', 'timeout' => 10])
            ->assertSessionHasErrors('base_url');

        $this->assertSame($antes, md5_file(base_path('.env')));
    }

    public function test_env_writer_refuses_line_breaks(): void
    {
        $metodo = new \ReflectionMethod(ReniecSettingsController::class, 'environmentValue');

        $this->expectException(\InvalidArgumentException::class);

        $metodo->invoke(new ReniecSettingsController(), "x\nAPP_DEBUG=true");
    }

    // ---------- Enlaces externos ----------

    public function test_server_downloads_only_from_public_addresses(): void
    {
        foreach (['http://127.0.0.1/x.jpg', 'http://localhost/x.jpg', 'http://192.168.1.1/x.jpg', 'http://10.0.0.1/x.jpg', 'http://169.254.169.254/latest', 'http://[::1]/x.jpg', 'ftp://8.8.8.8/x.jpg', 'file:///c:/xampp/htdocs/.env', 'http://usuario@8.8.8.8/x.jpg', 'no es un enlace'] as $url) {
            $this->assertFalse(EnlaceExterno::permitido($url), $url);
        }

        $this->assertTrue(EnlaceExterno::permitido('https://8.8.8.8/poster.jpg'));
    }

    public function test_poster_link_to_internal_address_is_refused(): void
    {
        \Illuminate\Support\Facades\Http::fake();
        $metodo = new \ReflectionMethod(\App\Http\Controllers\PeliculaController::class, 'downloadEstrenoImageFromUrl');

        $this->assertNull($metodo->invoke(app(\App\Http\Controllers\PeliculaController::class), 'http://192.168.1.1/admin'));
        \Illuminate\Support\Facades\Http::assertNothingSent();
    }
}
