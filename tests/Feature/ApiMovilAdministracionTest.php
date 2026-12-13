<?php

namespace Tests\Feature;

use App\Models\AccessLog;
use App\Models\AdminCode;
use App\Models\AuditLog;
use App\Models\Sucursal;
use App\Models\User;
use App\Support\MobileTokenManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Usuarios, roles, sucursales, seguridad y configuración desde la app. */
class ApiMovilAdministracionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private function cabecera(array $permisos = [], bool $superAdmin = true): array
    {
        $this->admin = User::factory()->create();
        if ($superAdmin) {
            $this->admin->assignRole(Role::findOrCreate('super-admin', 'web'));
        }
        foreach ($permisos as $permiso) {
            $this->admin->givePermissionTo(Permission::findOrCreate($permiso, 'web'));
        }
        [$token] = MobileTokenManager::issue($this->admin, ['device_name' => 'cel', 'platform' => 'android', 'actor' => $this->admin]);

        return ['Authorization' => 'Bearer ' . $token];
    }

    public function test_users_list_create_and_validation(): void
    {
        $h = $this->cabecera();
        Role::findOrCreate('cajero', 'web');
        $sucursal = Sucursal::first() ?? Sucursal::create(['name' => 'Principal', 'code' => 'principal', 'active' => true]);

        $this->getJson('/api/mobile/usuarios', $h)->assertOk()->assertJsonPath('totales.todos', 1);
        $this->getJson('/api/mobile/usuarios/formulario', $h)->assertOk()->assertJsonPath('data.sucursales.0.id', $sucursal->id);

        // Un error de validación llega como mensaje, no como página
        $this->postJson('/api/mobile/usuarios', ['name' => 'Ana'], $h)->assertStatus(422);

        $this->postJson('/api/mobile/usuarios', [
            'name' => 'Ana Torres', 'username' => 'ana', 'email' => 'ana@cine.test', 'sucursal_id' => $sucursal->id,
            'password' => 'Temporal123', 'password_confirmation' => 'Temporal123', 'role' => 'cajero',
        ], $h)->assertOk()->assertJsonPath('success', true);

        $ana = User::where('username', 'ana')->firstOrFail();
        $this->assertTrue((bool) $ana->force_password_change);
        $this->assertTrue($ana->hasRole('cajero'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'users.created']);

        $this->getJson("/api/mobile/usuarios/{$ana->id}", $h)->assertOk()->assertJsonPath('data.rol', 'cajero')->assertJsonPath('data.puede_gestionar', true);
    }

    public function test_security_actions_need_the_admin_code(): void
    {
        AdminCode::create(['code' => 'clave-1234']);
        $h = $this->cabecera();
        $otro = User::factory()->create(['locked_at' => now()]);

        $this->postJson("/api/mobile/usuarios/{$otro->id}/desbloquear", ['codigo_admin' => 'mal', 'observacion_seguridad' => 'Pidió ayuda en caja'], $h)->assertStatus(422);
        $this->postJson("/api/mobile/usuarios/{$otro->id}/desbloquear", ['codigo_admin' => 'clave-1234', 'observacion_seguridad' => 'Pidió ayuda en caja'], $h)
            ->assertOk()->assertJsonPath('success', true);
        $this->assertNull($otro->fresh()->locked_at);
    }

    public function test_roles_and_branches_follow_web_rules(): void
    {
        AdminCode::create(['code' => 'clave-1234']);
        $h = $this->cabecera();
        Permission::findOrCreate('sales.view', 'web');

        $this->postJson('/api/mobile/roles', ['name' => 'Ayudante Caja', 'permissions' => ['sales.view']], $h)->assertOk();
        $rol = Role::where('name', 'ayudante-caja')->firstOrFail();
        $this->getJson('/api/mobile/roles', $h)->assertOk()->assertJsonFragment(['nombre' => 'ayudante-caja']);

        $base = Role::where('name', 'super-admin')->first();
        $this->deleteJson("/api/mobile/roles/{$base->id}", ['codigo_admin' => 'clave-1234'], $h)->assertStatus(422);
        $this->deleteJson("/api/mobile/roles/{$rol->id}", ['codigo_admin' => 'clave-1234'], $h)->assertOk();

        Sucursal::query()->update(['active' => false]);
        $id = Sucursal::create(['name' => 'Sede Norte', 'code' => 'norte', 'active' => true])->id;
        $this->getJson('/api/mobile/sucursales', $h)->assertOk()->assertJsonFragment(['nombre' => 'Sede Norte']);
        $this->deleteJson("/api/mobile/sucursales/$id", [], $h)->assertStatus(422);
        $this->postJson('/api/mobile/sucursales', ['name' => 'Sede Sur', 'active' => true], $h)->assertOk();
        $this->assertDatabaseHas('sucursales', ['code' => 'sede-sur']);
    }

    public function test_admin_code_is_never_sent_and_needs_the_current_one(): void
    {
        AdminCode::create(['code' => 'clave-1234']);
        $h = $this->cabecera();

        $this->getJson('/api/mobile/codigo-admin', $h)->assertOk()->assertJsonPath('data.configurado', true)->assertJsonMissing(['clave-1234']);
        // Aun siendo super-admin, en el celular se pide el código actual
        $this->postJson('/api/mobile/codigo-admin', ['code' => 'nueva-5678'], $h)->assertStatus(422);
        $this->postJson('/api/mobile/codigo-admin', ['code' => 'nueva-5678', 'codigo_actual' => 'clave-1234'], $h)->assertOk();
        $this->assertTrue(\App\Support\AdminCodeGuard::validate('nueva-5678'));
    }

    public function test_company_settings_audit_access_and_notifications(): void
    {
        $h = $this->cabecera();

        $this->putJson('/api/mobile/empresa', ['company_name' => 'Cine Estación SAC', 'ruc' => '20123456789', 'website' => 'cineestacion.pe'], $h)->assertOk();
        $this->getJson('/api/mobile/empresa', $h)->assertOk()->assertJsonPath('data.website', 'https://cineestacion.pe');

        AuditLog::create(['actor_id' => $this->admin->id, 'action' => 'users.deleted', 'description' => 'Prueba']);
        $this->getJson('/api/mobile/auditoria', $h)->assertOk()->assertJsonPath('resumen.sensibles', 1);

        AccessLog::create(['user_id' => $this->admin->id, 'event' => 'login.failed', 'status' => 'warning', 'happened_at' => now()]);
        $this->getJson('/api/mobile/accesos?rango=todo', $h)->assertOk()->assertJsonPath('resumen.fallidos', 1);

        $this->getJson('/api/mobile/notificaciones', $h)->assertOk()->assertJsonStructure(['data' => ['cantidad', 'avisos']]);
    }

    public function test_permissions(): void
    {
        $h = $this->cabecera(['sales.view'], superAdmin: false);
        $this->getJson('/api/mobile/usuarios', $h)->assertForbidden();
        $this->getJson('/api/mobile/roles', $h)->assertForbidden();
        $this->getJson('/api/mobile/auditoria', $h)->assertForbidden();
        $this->getJson('/api/mobile/codigo-admin', $h)->assertForbidden();
        $this->postJson('/api/mobile/codigo-admin', ['code' => 'nueva-5678'], $h)->assertForbidden();
    }
}
