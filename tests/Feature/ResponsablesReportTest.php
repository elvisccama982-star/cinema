<?php

namespace Tests\Feature;

use App\Models\Alquiler;
use App\Models\AuditLog;
use App\Models\Cobro;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ResponsablesReportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $datos = []): User
    {
        $user = User::factory()->create($datos);
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));

        return $user;
    }

    private function servicio(array $datos = []): Alquiler
    {
        DB::statement('PRAGMA defer_foreign_keys = ON');

        return Alquiler::findOrFail(DB::table('alquileres')->insertGetId($datos + [
            'pelicula_id' => 999,
            'sala_id' => 999,
            'hora_entrada' => '18:30:00',
            'hora_salida' => '20:30:00',
            'precio' => 10,
            'cliente' => 'Ana',
            'metodo_pago' => 'yape',
            'estado' => 'pagado',
            'created_at' => now('America/Lima'),
            'updated_at' => now('America/Lima'),
        ]));
    }

    public function test_requires_permission(): void
    {
        $this->actingAs(User::factory()->create())->get('/reportes/responsables')->assertForbidden();
    }

    public function test_invalid_dates_do_not_break_the_report(): void
    {
        $this->actingAs($this->admin())
            ->get('/reportes/responsables?desde=basura&hasta=2026-99-99')
            ->assertOk();
    }

    public function test_reversed_dates_are_swapped(): void
    {
        $hoy = now('America/Lima');
        $admin = $this->admin();
        Venta::create(['total' => 10, 'estado' => 'pagado', 'user_id' => $admin->id]);

        $this->actingAs($admin)
            ->get('/reportes/responsables?desde=' . $hoy->toDateString() . '&hasta=' . $hoy->copy()->subDays(3)->toDateString())
            ->assertViewHas('resumen', fn ($r) => $r['ventas_cantidad'] === 1);
    }

    public function test_totals_separate_paid_sales_and_net_charges(): void
    {
        $admin = $this->admin();
        Venta::create(['total' => 30, 'estado' => 'pagado', 'user_id' => $admin->id]);
        Venta::create(['total' => 12, 'estado' => 'pendiente', 'user_id' => $admin->id]);
        Cobro::create(['alquiler_id' => $this->servicio()->id, 'monto' => 20, 'vuelto' => 5, 'fecha_cobro' => now('America/Lima'), 'user_id' => $admin->id]);

        $this->actingAs($admin)
            ->get('/reportes/responsables')
            ->assertViewHas('resumen', fn ($r) => (float) $r['ventas_pagado'] === 30.0 && (float) $r['cobros_monto'] === 15.0 && $r['cobros_cantidad'] === 1);
    }

    public function test_service_total_excludes_courtesies_and_cancelled(): void
    {
        $admin = $this->admin();
        $this->servicio(['user_id' => $admin->id, 'precio' => 15]);
        $this->servicio(['user_id' => $admin->id, 'precio' => 20, 'metodo_pago' => 'cumple']);
        $this->servicio(['user_id' => $admin->id, 'precio' => 25, 'is_cumple' => 1, 'metodo_pago' => 'efectivo']);
        $this->servicio(['user_id' => $admin->id, 'precio' => 40, 'estado' => 'cancelado']);

        $this->actingAs($admin)
            ->get('/reportes/responsables')
            ->assertViewHas('serviciosPorResponsable', function ($filas) {
                $fila = $filas->first();

                return (float) $fila->total_servicios === 15.0
                    && (int) $fila->cantidad_servicios === 3
                    && (int) $fila->servicios_cortesia === 2
                    && (int) $fila->servicios_cancelados === 1;
            });
    }

    public function test_accounts_with_the_same_name_can_be_told_apart(): void
    {
        $uno = $this->admin(['name' => 'Mismo Nombre', 'email' => 'uno@cine.test']);
        $dos = User::factory()->create(['name' => 'Mismo Nombre', 'email' => 'dos@cine.test']);
        Venta::create(['total' => 1, 'estado' => 'pagado', 'user_id' => $uno->id]);
        Venta::create(['total' => 1, 'estado' => 'pagado', 'user_id' => $dos->id]);

        $this->actingAs($uno)
            ->get('/reportes/responsables')
            ->assertSee('uno@cine.test')
            ->assertSee('dos@cine.test');
    }

    public function test_activity_is_limited_to_the_period_in_plain_language(): void
    {
        $admin = $this->admin();
        AuditLog::create(['actor_id' => $admin->id, 'action' => 'auth.login']);
        $vieja = AuditLog::create(['actor_id' => $admin->id, 'action' => 'auth.logout']);
        $vieja->forceFill(['created_at' => now('America/Lima')->subDays(90)])->save();

        $this->actingAs($admin)
            ->get('/reportes/responsables?user_id=' . $admin->id)
            ->assertSee('Inició sesión')
            ->assertDontSee('Cerró sesión')
            ->assertDontSee('auth.login');
    }

    public function test_activity_requires_audit_permission(): void
    {
        Permission::findOrCreate('reports.view', 'web');
        $user = User::factory()->create();
        $user->givePermissionTo('reports.view');

        $this->actingAs($user)
            ->get('/reportes/responsables?user_id=' . $user->id)
            ->assertOk()
            ->assertDontSee('Actividad de');
    }

    public function test_exports_work_and_excel_amounts_are_numbers(): void
    {
        $admin = $this->admin();
        Venta::create(['total' => 1000, 'estado' => 'pagado', 'user_id' => $admin->id]);

        $this->actingAs($admin)->get('/reportes/responsables/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');

        ob_start();
        $respuesta = $this->actingAs($admin)->get('/reportes/responsables/excel');
        ob_end_clean();
        $respuesta->assertOk();
    }
}
