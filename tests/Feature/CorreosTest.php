<?php

namespace Tests\Feature;

use App\Mail\AccessHistoryReportMail;
use App\Mail\DailyCashReportMail;
use App\Mail\OperationalAlertsMail;
use App\Mail\UserCredentialMail;
use App\Models\AdminCode;
use App\Models\AuditLog;
use App\Models\Caja;
use App\Models\User;
use App\Support\MailDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CorreosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.default' => 'array', 'mail.from.address' => 'cine@test.com']);
        $this->admin = User::factory()->create(['name' => 'Elvis Admin']);
        $this->admin->assignRole(Role::findOrCreate('super-admin', 'web'));
        AdminCode::create(['code' => '1234']);
    }

    private function fila(array $datos = []): array
    {
        return $datos + [
            'ticket_codigo' => 'CJ-1',
            'estado' => 'cerrada',
            'fecha_apertura' => '02/11/2026 08:00 AM',
            'fecha_cierre' => '02/11/2026 06:00 PM',
            'responsable_apertura' => 'Ana',
            'responsable_cierre' => 'Ana',
            'monto_apertura' => 50.0,
            'total_ingresos' => 120.0,
            'saldo_esperado_efectivo' => 170.0,
            'monto_contado' => 170.0,
            'diferencia' => 0.0,
            'observacion_cierre' => 'Sin observaciones',
        ];
    }

    private function cuadre(array $filas, ?string $nota = null, ?string $pdf = null): DailyCashReportMail
    {
        return new DailyCashReportMail(
            ['total_ingresos' => 120, 'efectivo' => 100, 'yape' => 15, 'otros' => 5],
            $filas,
            '02/11/2026',
            $nota,
            'Elvis Admin',
            $pdf
        );
    }

    public function test_cuadre_says_the_result_in_the_subject(): void
    {
        $this->assertSame('Caja cuadrada', $this->cuadre([$this->fila()])->estado()['titulo']);
        $this->assertSame('Falta S/ 5.00', $this->cuadre([$this->fila(['diferencia' => -5.0, 'monto_contado' => 165.0])])->estado()['titulo']);
        $this->assertSame('Sobra S/ 2.50', $this->cuadre([$this->fila(['diferencia' => 2.5])])->estado()['titulo']);
        $this->assertSame('1 caja sin arqueo', $this->cuadre([$this->fila(['monto_contado' => null])])->estado()['titulo']);
        $this->assertSame('Sin movimientos', $this->cuadre([])->estado()['titulo']);

        $this->cuadre([$this->fila(['diferencia' => -5.0])])->assertHasSubject('Cuadre de caja 02/11/2026 · Falta S/ 5.00');
    }

    public function test_shortage_is_not_hidden_by_a_surplus_in_another_shift(): void
    {
        $estado = $this->cuadre([$this->fila(['diferencia' => -5.0]), $this->fila(['diferencia' => 5.0])])->estado();

        $this->assertSame('Falta S/ 5.00', $estado['titulo']);
        $this->assertStringContainsString('sobran S/ 5.00', $estado['detalle']);
    }

    public function test_cuadre_shows_shifts_and_escapes_text(): void
    {
        $html = $this->cuadre([$this->fila(['observacion_cierre' => '<b>Faltó</b> sencillo'])], 'Revisar turno <noche>')->render();

        $this->assertStringContainsString('CJ-1', $html);
        $this->assertStringContainsString('S/ 170.00', $html);
        $this->assertStringContainsString('&lt;b&gt;Faltó&lt;/b&gt; sencillo', $html);
        $this->assertStringContainsString('Revisar turno &lt;noche&gt;', $html);
    }

    public function test_cuadre_attaches_the_pdf_only_when_it_exists(): void
    {
        $this->assertCount(1, $this->cuadre([$this->fila()], null, '%PDF')->attachments());
        $this->assertSame([], $this->cuadre([$this->fila()])->attachments());
    }

    public function test_cuadre_is_sent_with_pdf_and_without_a_note(): void
    {
        Mail::fake();
        Caja::create(['user_id' => $this->admin->id, 'monto_apertura' => 10, 'fecha_apertura' => now('America/Lima'), 'estado' => 'abierta']);

        $this->actingAs($this->admin)
            ->post('/caja/reporte-diario/enviar', ['fecha' => now('America/Lima')->toDateString(), 'destinatario' => 'jefe@cine.test', 'codigo_admin' => '1234'])
            ->assertSessionHas('success');

        Mail::assertSent(DailyCashReportMail::class, fn ($mail) => $mail->hasTo('jefe@cine.test') && $mail->pdf !== null && str_starts_with($mail->pdf, '%PDF'));
    }

    public function test_failed_send_keeps_the_form_and_explains_why(): void
    {
        Mail::shouldReceive('mailer')->andThrow(new RuntimeException('Failed to authenticate on SMTP server: 535 BadCredentials'));

        $this->actingAs($this->admin)
            ->from('/caja/reporte-diario')
            ->post('/caja/reporte-diario/enviar', ['fecha' => now('America/Lima')->toDateString(), 'destinatario' => 'jefe@cine.test', 'codigo_admin' => '1234'])
            ->assertSessionHas('error', fn ($mensaje) => str_contains($mensaje, 'contraseña de aplicación'))
            ->assertSessionHasInput('destinatario', 'jefe@cine.test')
            ->assertSessionMissing('_old_input.codigo_admin');

        $this->assertSame(0, AuditLog::where('action', 'cash.daily_report_emailed')->count());
    }

    public function test_preview_shows_the_mail_without_sending(): void
    {
        Mail::fake();

        $this->actingAs($this->admin)
            ->get('/caja/reporte-diario/vista-correo')
            ->assertOk()
            ->assertSee('Cuadre de caja');

        Mail::assertNothingSent();
    }

    public function test_report_screen_suggests_recent_recipients_and_requires_permission(): void
    {
        AuditLog::create(['action' => 'cash.daily_report_emailed', 'actor_id' => $this->admin->id, 'metadata' => ['destinatario' => 'jefe@cine.test']]);

        $this->actingAs($this->admin)->get('/caja/reporte-diario')->assertSee('data-ev-correo="jefe@cine.test"', false);
        $this->actingAs(User::factory()->create())->get('/caja/reporte-diario/vista-correo')->assertForbidden();
    }

    public function test_motive_never_exposes_the_technical_error(): void
    {
        $this->assertStringContainsString('contraseña de aplicación', MailDelivery::motivo(new RuntimeException('535 usuario@gmail.com')));
        $this->assertStringContainsString('conectar', MailDelivery::motivo(new RuntimeException('Connection could not be established')));
        $this->assertStringContainsString('dirección de destino', MailDelivery::motivo(new RuntimeException('550 no such user')));
        $this->assertStringNotContainsString('raro', MailDelivery::motivo(new RuntimeException('error raro')));
    }

    public function test_failed_credentials_mail_does_not_change_the_password(): void
    {
        $persona = User::factory()->create(['password' => Hash::make('clave-actual')]);
        Mail::shouldReceive('mailer')->andThrow(new RuntimeException('Connection could not be established'));

        $this->actingAs($this->admin)
            ->post('/usuarios/' . $persona->id . '/enviar-credencial', ['codigo_admin' => '1234', 'observacion_seguridad' => 'Olvidó su clave de acceso'])
            ->assertSessionHas('error', fn ($mensaje) => str_contains($mensaje, 'no cambió'));

        $this->assertTrue(Hash::check('clave-actual', $persona->fresh()->password));
    }

    public function test_credentials_mail_changes_the_password_when_it_goes_out(): void
    {
        Mail::fake();
        $persona = User::factory()->create(['password' => Hash::make('clave-actual')]);

        $this->actingAs($this->admin)
            ->post('/usuarios/' . $persona->id . '/enviar-credencial', ['codigo_admin' => '1234', 'observacion_seguridad' => 'Olvidó su clave de acceso'])
            ->assertSessionHas('success');

        $this->assertFalse(Hash::check('clave-actual', $persona->fresh()->password));
        Mail::assertSent(UserCredentialMail::class, fn ($mail) => Hash::check($mail->temporaryPassword, $persona->fresh()->password));
    }

    public function test_all_mails_render_with_company_name_and_text_version(): void
    {
        $persona = User::factory()->create(['name' => 'Ana Prueba']);
        $alertas = new OperationalAlertsMail(
            ['stock_bajo' => 1, 'por_vencer' => 0, 'vencidos' => 2, 'caja_extensa' => 0, 'permisos_altos' => 0, 'inactivos' => 0],
            ['productos_stock_bajo' => [(object) ['nombre' => 'Cancha', 'stock' => 1]], 'productos_vencidos' => [(object) ['nombre' => 'Gaseosa', 'fecha_vencimiento' => '2026-01-01']], 'productos_por_vencer' => [], 'cajas_extensas' => [], 'usuarios_permisos_altos' => []],
            null,
            'Elvis Admin'
        );
        $accesos = new AccessHistoryReportMail(
            ['eventos' => 1, 'ingresos' => 1, 'fallidos' => 0, 'bloqueos' => 0, 'cierres' => 0, 'total_filtrado' => 1],
            [['fecha' => '02/11/2026', 'evento' => 'Ingreso', 'usuario' => 'Ana', 'correo' => 'ana@cine.test', 'estado' => 'OK', 'detalle' => '']],
            'Hoy',
            null,
            'Elvis Admin'
        );
        $credenciales = new UserCredentialMail($persona, 'Temp-1234', 'http://cine.test/login');

        $alertas->assertSeeInHtml('2 alertas urgentes');
        $alertas->assertSeeInHtml('Gaseosa');
        $alertas->assertSeeInText('Vencidos: 2');
        $accesos->assertSeeInHtml('Sin intentos fallidos ni bloqueos');
        $accesos->assertSeeInText('Ingreso');
        $credenciales->assertSeeInHtml('Temp-1234');
        $credenciales->assertSeeInText('Temp-1234');
        $this->cuadre([$this->fila()])->assertSeeInText('Caja cuadrada');
        $alertas->assertFrom('cine@test.com', \App\Models\CompanySetting::current()->display_name);
    }

    public function test_password_reset_email_uses_the_company_design(): void
    {
        $user = \App\Models\User::factory()->create(["name" => "Ana Quispe"]);
        $correo = (new \Illuminate\Auth\Notifications\ResetPassword("token-x"))->toMail($user);
        $html = (string) $correo->render();

        $this->assertStringStartsWith("Restablece tu clave de ", $correo->subject);
        $this->assertStringContainsString("Hola, <strong>Ana Quispe</strong>", $html);
        $this->assertStringContainsString("/reset-password/token-x", $html);
        $this->assertStringContainsString("correo automático del sistema", $html);
        $this->assertStringNotContainsString("Laravel", $html);
        $this->assertStringContainsString("/reset-password/token-x", $correo->actionUrl);
    }
}
