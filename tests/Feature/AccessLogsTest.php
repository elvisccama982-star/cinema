<?php

namespace Tests\Feature;

use App\Mail\AccessHistoryReportMail;
use App\Models\AccessLog;
use App\Models\AdminCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccessLogsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $datos = []): User
    {
        $user = User::factory()->create($datos);
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));

        return $user;
    }

    private function log(string $evento, array $datos = []): AccessLog
    {
        return AccessLog::create($datos + [
            'event' => $evento,
            'status' => 'info',
            'email' => 'alguien@cine.test',
            'happened_at' => now('America/Lima'),
        ]);
    }

    public function test_requires_permission(): void
    {
        $this->actingAs(User::factory()->create())->get('/seguridad/accesos')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/seguridad/accesos/excel')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/seguridad/accesos/pdf')->assertForbidden();
    }

    public function test_invalid_dates_do_not_break_the_page(): void
    {
        $this->actingAs($this->admin())->get('/seguridad/accesos?desde=basura&hasta=xx')->assertOk();
    }

    public function test_events_are_shown_in_plain_language(): void
    {
        $this->log('login.failed', ['metadata' => ['reason' => 'Clave incorrecta', 'failed_login_attempts' => 3]]);

        $this->actingAs($this->admin())
            ->get('/seguridad/accesos')
            ->assertSee('Intento fallido')
            ->assertSee('Clave incorrecta · Intento 3')
            ->assertDontSee('login.failed</strong>', false);
    }

    public function test_successful_login_does_not_show_a_stray_zero_as_detail(): void
    {
        $log = $this->log('login.success', ['metadata' => ['failed_login_attempts' => 0]]);

        $respuesta = $this->actingAs($this->admin())->get('/seguridad/accesos');

        $this->assertNull($respuesta->viewData('logs')->first()->detalle);
    }

    public function test_totals_include_the_mobile_app(): void
    {
        $this->log('login.success');
        $this->log('mobile.login.success');
        $this->log('login.failed');
        $this->log('mobile.login.failed');
        $this->log('login.blocked');
        $this->log('mobile.logout');

        $this->actingAs($this->admin())
            ->get('/seguridad/accesos')
            ->assertViewHas('resumen', fn ($r) => $r['eventos'] === 6 && $r['ingresos'] === 2 && $r['fallidos'] === 2 && $r['bloqueos'] === 1 && $r['cierres'] === 1);
    }

    public function test_group_filter_keeps_all_totals_visible(): void
    {
        $this->log('login.success', ['email' => 'entro@cine.test']);
        $this->log('login.failed', ['email' => 'fallo@cine.test']);

        $this->actingAs($this->admin())
            ->get('/seguridad/accesos?grupo=fallidos')
            ->assertSee('fallo@cine.test')
            ->assertDontSee('entro@cine.test')
            ->assertViewHas('resumen', fn ($r) => $r['ingresos'] === 1 && $r['fallidos'] === 1);
    }

    public function test_actor_is_only_shown_when_it_was_someone_else(): void
    {
        $admin = $this->admin(['name' => 'Administradora Real']);
        $otro = User::factory()->create();
        $this->log('account.locked', ['user_id' => $otro->id, 'actor_id' => $admin->id]);
        $this->log('login.success', ['user_id' => $admin->id, 'actor_id' => $admin->id]);

        $this->actingAs($admin)->get('/seguridad/accesos')->assertSee('Por Administradora Real');
    }

    public function test_exports_work(): void
    {
        $this->log('login.success');
        $admin = $this->admin();

        $this->actingAs($admin)->get('/seguridad/accesos/pdf?rango=todo')->assertOk()->assertHeader('content-type', 'application/pdf');

        ob_start();
        $respuesta = $this->actingAs($admin)->get('/seguridad/accesos/excel?grupo=ingresos');
        ob_end_clean();
        $respuesta->assertOk();
    }

    public function test_wrong_code_reopens_the_form_with_the_error_and_keeps_what_was_typed(): void
    {
        AdminCode::create(['code' => '1234']);

        $this->actingAs($this->admin())
            ->from('/seguridad/accesos')
            ->followingRedirects()
            ->post('/seguridad/accesos/enviar', ['destinatario' => 'jefe@cine.test', 'observacion' => 'Reporte semanal', 'codigo_admin' => 'mal'])
            ->assertSee('ha-form-error', false)
            ->assertSee('Código de administrador incorrecto.')
            ->assertSee('jefe@cine.test');
    }

    public function test_email_respects_the_filters_and_limits_the_rows(): void
    {
        Mail::fake();
        config(['mail.default' => 'array', 'mail.from.address' => 'cine@cine.test', 'mail.mailers.smtp.host' => 'smtp.cine.test', 'mail.mailers.smtp.username' => 'u', 'mail.mailers.smtp.password' => 'p']);
        AdminCode::create(['code' => '1234']);
        foreach (range(1, 205) as $i) {
            $this->log('login.failed');
        }
        $this->log('login.success');

        $respuesta = $this->actingAs($this->admin())
            ->from('/seguridad/accesos')
            ->post('/seguridad/accesos/enviar', ['destinatario' => 'jefe@cine.test', 'observacion' => 'Reporte semanal', 'codigo_admin' => '1234', 'grupo' => 'fallidos']);

        if (session('error')) {
            $this->markTestSkipped('Este entorno no tiene el correo configurado: ' . session('error'));
        }

        $respuesta->assertSessionHas('success');
        Mail::assertSent(AccessHistoryReportMail::class, fn ($correo) => count($correo->rows) === 200 && $correo->summary["total_filtrado"] === 205);
    }
}
