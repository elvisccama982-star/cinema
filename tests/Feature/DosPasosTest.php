<?php

namespace Tests\Feature;

use App\Models\AdminCode;
use App\Models\User;
use App\Support\Totp;
use App\Support\VerificacionDosPasos;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DosPasosTest extends TestCase
{
    use RefreshDatabase;

    private const SECRETO = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-05 10:00:00', 'America/Lima'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function conDosPasos(array $datos = []): User
    {
        $user = User::factory()->create($datos);
        [, $huellas] = VerificacionDosPasos::nuevosCodigosRecuperacion();
        $user->forceFill(['two_factor_secret' => self::SECRETO, 'two_factor_recovery_codes' => $huellas, 'two_factor_confirmed_at' => now()])->save();

        return $user;
    }

    private function codigo(int $desfase = 0): string
    {
        return Totp::codigo(self::SECRETO, Totp::pasoActual() + $desfase);
    }

    private function ingresar(User $user)
    {
        return $this->post('/login', ['username' => $user->username, 'password' => 'password']);
    }

    private function verificar(string $codigo)
    {
        return $this->post('/login/verificacion', ['codigo' => $codigo]);
    }

    // ---------- Algoritmo ----------

    public function test_codes_match_the_official_test_vectors(): void
    {
        $secreto = Totp::base32('12345678901234567890');

        $this->assertSame('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', $secreto);
        $this->assertSame('287082', Totp::codigo($secreto, (int) floor(59 / 30)));
        $this->assertSame('081804', Totp::codigo($secreto, (int) floor(1111111109 / 30)));
        $this->assertSame('005924', Totp::codigo($secreto, (int) floor(1234567890 / 30)));
    }

    public function test_accepts_small_clock_differences_only(): void
    {
        $this->assertNotNull(Totp::pasoDe(self::SECRETO, $this->codigo(-1)));
        $this->assertNotNull(Totp::pasoDe(self::SECRETO, $this->codigo(1)));
        $this->assertNull(Totp::pasoDe(self::SECRETO, $this->codigo(-3)));
    }

    public function test_setup_address_is_what_the_app_expects(): void
    {
        $uri = Totp::uri(self::SECRETO, 'elvis', 'Cine Estación');

        $this->assertStringStartsWith('otpauth://totp/Cine%20Estaci%C3%B3n%3Aelvis?secret=' . self::SECRETO, $uri);
        $this->assertStringContainsString('&digits=6&period=30', $uri);
    }

    // ---------- Ingreso ----------

    public function test_user_without_authenticator_logs_in_as_always(): void
    {
        $this->ingresar(User::factory()->create())->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
    }

    public function test_password_alone_does_not_log_in(): void
    {
        $this->ingresar($this->conDosPasos())->assertRedirect(route('login.dos-pasos'));

        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/login/verificacion')->assertOk()->assertSee('Verificación en dos pasos');
    }

    public function test_correct_code_logs_in(): void
    {
        $user = $this->conDosPasos();
        $this->ingresar($user);

        $this->verificar($this->codigo())->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('access_logs', ['event' => 'login.success', 'user_id' => $user->id]);
    }

    public function test_wrong_password_never_reaches_the_second_step(): void
    {
        $user = $this->conDosPasos();

        $this->post('/login', ['username' => $user->username, 'password' => 'mala'])->assertSessionHasErrors('username');

        $this->get('/login/verificacion')->assertRedirect(route('login'));
    }

    public function test_second_step_without_password_is_rejected(): void
    {
        $this->conDosPasos();

        $this->verificar($this->codigo())->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_wrong_code_does_not_log_in_and_is_recorded(): void
    {
        $user = $this->conDosPasos();
        $this->ingresar($user);

        $this->from('/login/verificacion')->verificar('000000')->assertSessionHasErrors('codigo');

        $this->assertGuest();
        $this->assertDatabaseHas('access_logs', ['event' => 'login.two_factor.failed', 'user_id' => $user->id]);
    }

    public function test_same_code_cannot_be_used_twice(): void
    {
        $user = $this->conDosPasos();
        $codigo = $this->codigo();

        $this->ingresar($user);
        $this->verificar($codigo);
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        $this->ingresar($user);
        $this->from('/login/verificacion')->verificar($codigo)->assertSessionHasErrors('codigo');

        $this->assertGuest();
    }

    public function test_too_many_wrong_codes_block_even_the_right_one(): void
    {
        $user = $this->conDosPasos();
        $this->ingresar($user);

        foreach (range(1, 5) as $intento) {
            $this->from('/login/verificacion')->verificar('000000');
        }

        $this->from('/login/verificacion')->verificar($this->codigo())->assertRedirect(route('login'));
        $this->assertGuest();

        // Volver a poner la clave no reinicia el límite
        $this->ingresar($user);
        $this->from('/login/verificacion')->verificar($this->codigo());
        $this->assertGuest();
    }

    public function test_second_step_expires(): void
    {
        $this->ingresar($this->conDosPasos());

        Carbon::setTestNow(now()->addMinutes(11));

        $this->verificar($this->codigo())->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_deactivated_user_cannot_finish_the_second_step(): void
    {
        $user = $this->conDosPasos();
        $this->ingresar($user);
        $user->forceFill(['activo' => false])->save();

        $this->verificar($this->codigo())->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_temporary_password_is_still_asked_after_the_code(): void
    {
        $user = $this->conDosPasos(['force_password_change' => true]);
        $this->ingresar($user);

        $this->verificar($this->codigo())->assertRedirect(route('security.force-password.edit'));
    }

    // ---------- Códigos de recuperación ----------

    public function test_recovery_code_works_once(): void
    {
        $user = $this->conDosPasos();
        [$codigos, $huellas] = VerificacionDosPasos::nuevosCodigosRecuperacion();
        $user->forceFill(['two_factor_recovery_codes' => $huellas])->save();

        $this->ingresar($user);
        $this->verificar(strtolower($codigos[0]))->assertRedirect(route('profile.edit'));
        $this->assertAuthenticatedAs($user);
        $this->assertCount(7, $user->fresh()->two_factor_recovery_codes);
        $this->post('/logout');

        $this->ingresar($user);
        $this->from('/login/verificacion')->verificar($codigos[0])->assertSessionHasErrors('codigo');
        $this->assertGuest();
    }

    // ---------- Activar desde el perfil ----------

    public function test_activation_requires_password_and_a_valid_code(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/profile')->assertSee('Vincular con código QR')->assertDontSee('name="clave_actual"', false);

        // El QR se ve sin escribir la clave y todavía no cambia nada en la cuenta
        $this->actingAs($user)->post('/profile/dos-pasos')->assertRedirect();
        $secreto = session('dos_pasos.secreto_nuevo');
        $this->assertNotEmpty($secreto);

        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('<svg', false)->assertSee(trim(chunk_split($secreto, 4, ' ')));
        $this->assertFalse($user->fresh()->tieneDosPasos());

        $bien = Totp::codigo($secreto, Totp::pasoActual());

        $this->actingAs($user)->post('/profile/dos-pasos/confirmar', ['clave_actual' => 'password', 'codigo' => '000000'])->assertSessionHasErrorsIn('dosPasos', 'codigo');
        $this->actingAs($user)->post('/profile/dos-pasos/confirmar', ['clave_actual' => 'mala', 'codigo' => $bien])->assertSessionHasErrorsIn('dosPasos', 'clave_actual');
        $this->actingAs($user)->post('/profile/dos-pasos/confirmar', ['codigo' => $bien])->assertSessionHasErrorsIn('dosPasos', 'clave_actual');
        $this->assertFalse($user->fresh()->tieneDosPasos());
        $this->assertSame($secreto, session('dos_pasos.secreto_nuevo'));

        $this->actingAs($user)
            ->post('/profile/dos-pasos/confirmar', ['clave_actual' => 'password', 'codigo' => $bien])
            ->assertSessionHas('success')
            ->assertSessionHas('codigos_recuperacion', fn ($codigos) => count($codigos) === 8);

        $this->assertTrue($user->fresh()->tieneDosPasos());
        $this->assertNull(session('dos_pasos.secreto_nuevo'));
    }

    public function test_opening_the_qr_twice_keeps_the_same_secret_until_canceled(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/profile/dos-pasos');
        $secreto = session('dos_pasos.secreto_nuevo');

        $this->actingAs($user)->post('/profile/dos-pasos');
        $this->assertSame($secreto, session('dos_pasos.secreto_nuevo'));

        $this->actingAs($user)->post('/profile/dos-pasos/cancelar');
        $this->assertNull(session('dos_pasos.secreto_nuevo'));
    }

    public function test_secret_is_encrypted_and_never_serialized(): void
    {
        $user = $this->conDosPasos();

        $this->assertStringNotContainsString(self::SECRETO, (string) DB::table('users')->where('id', $user->id)->value('two_factor_secret'));
        $this->assertArrayNotHasKey('two_factor_secret', $user->fresh()->toArray());
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $user->fresh()->toArray());
    }

    public function test_recovery_codes_are_shown_only_once(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/profile/dos-pasos');
        $secreto = session('dos_pasos.secreto_nuevo');
        $this->actingAs($user)->post('/profile/dos-pasos/confirmar', ['clave_actual' => 'password', 'codigo' => Totp::codigo($secreto, Totp::pasoActual())]);

        $this->actingAs($user)->get('/profile')->assertSee('Guarda estos códigos de recuperación ahora');
        $this->actingAs($user)->get('/profile')->assertDontSee('Guarda estos códigos de recuperación ahora')->assertSee('quedan 8 códigos');
    }

    public function test_deactivation_needs_password_and_code(): void
    {
        $user = $this->conDosPasos();

        $this->actingAs($user)->delete('/profile/dos-pasos', ['clave_actual' => 'password', 'codigo' => '000000'])->assertSessionHasErrorsIn('dosPasos', 'codigo');
        $this->actingAs($user)->delete('/profile/dos-pasos', ['clave_actual' => 'mala', 'codigo' => $this->codigo()])->assertSessionHasErrorsIn('dosPasos', 'clave_actual');
        $this->assertTrue($user->fresh()->tieneDosPasos());

        $this->actingAs($user)->delete('/profile/dos-pasos', ['clave_actual' => 'password', 'codigo' => $this->codigo()])->assertSessionHas('success');

        $this->assertFalse($user->fresh()->tieneDosPasos());
        $this->assertNull($user->fresh()->two_factor_secret);
    }

    public function test_new_recovery_codes_replace_the_old_ones(): void
    {
        $user = $this->conDosPasos();
        $antes = $user->two_factor_recovery_codes;

        $this->actingAs($user)->post('/profile/dos-pasos/codigos', ['clave_actual' => 'password'])->assertSessionHas('codigos_recuperacion');

        $this->assertNotEquals($antes, $user->fresh()->two_factor_recovery_codes);
    }

    // ---------- Administración ----------

    public function test_admin_can_remove_it_with_the_admin_code(): void
    {
        AdminCode::create(['code' => 'clave-admin']);
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('super-admin', 'web'));
        $persona = $this->conDosPasos();

        $this->actingAs($admin)
            ->post('/usuarios/' . $persona->id . '/quitar-dos-pasos', ['codigo_admin' => 'mala', 'observacion_seguridad' => 'Perdió su celular'])
            ->assertSessionHas('error');
        $this->assertTrue($persona->fresh()->tieneDosPasos());

        $this->actingAs($admin)
            ->post('/usuarios/' . $persona->id . '/quitar-dos-pasos', ['codigo_admin' => 'clave-admin', 'observacion_seguridad' => 'Perdió su celular'])
            ->assertSessionHas('success');
        $this->assertFalse($persona->fresh()->tieneDosPasos());
        $this->assertDatabaseHas('access_logs', ['event' => 'account.two_factor.disabled', 'user_id' => $persona->id]);
    }

    public function test_user_without_permission_cannot_remove_it(): void
    {
        $persona = $this->conDosPasos();

        $this->actingAs(User::factory()->create())
            ->post('/usuarios/' . $persona->id . '/quitar-dos-pasos', ['codigo_admin' => 'x', 'observacion_seguridad' => 'Perdió su celular'])
            ->assertSessionHas('error');

        $this->assertTrue($persona->fresh()->tieneDosPasos());
    }

    public function test_console_command_removes_it_as_a_last_resort(): void
    {
        $persona = $this->conDosPasos(['username' => 'ana']);

        $this->artisan('usuario:quitar-dos-pasos', ['usuario' => 'ana'])->assertSuccessful();
        $this->assertFalse($persona->fresh()->tieneDosPasos());

        $this->artisan('usuario:quitar-dos-pasos', ['usuario' => 'nadie'])->assertFailed();
    }

    // ---------- App móvil ----------

    private function ingresarMovil(User $user, array $extra = [])
    {
        return $this->postJson('/api/mobile/auth/login', $extra + ['login' => $user->username, 'password' => 'password', 'device_name' => 'Prueba']);
    }

    public function test_mobile_login_cannot_skip_the_code(): void
    {
        $user = $this->conDosPasos();

        $this->ingresarMovil($user)
            ->assertStatus(422)
            ->assertJson(['two_factor_required' => true])
            ->assertJsonMissingPath('token');

        $this->ingresarMovil($user, ['two_factor_code' => '000000'])
            ->assertStatus(422)
            ->assertJsonMissingPath('token');

        $this->ingresarMovil($user, ['two_factor_code' => $this->codigo()])
            ->assertOk()
            ->assertJsonStructure(['token']);
    }

    public function test_mobile_login_without_authenticator_is_unchanged(): void
    {
        $this->ingresarMovil(User::factory()->create())->assertOk()->assertJsonStructure(['token']);
    }
}
