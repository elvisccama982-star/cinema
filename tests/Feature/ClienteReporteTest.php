<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClienteReporteTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_shows_summary_birthdays_and_duplicates(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('super-admin', 'web'));

        Cliente::create(['dni' => '12345678', 'nombre' => 'Ana', 'nombre_completo' => 'ANA TORRES', 'email' => 'ana1@example.test', 'telefono' => '900000001', 'fecha_nacimiento' => now('America/Lima')->subYears(30)]);
        Cliente::create(['dni' => '87654321', 'nombre' => 'Ana', 'nombre_completo' => 'ANA TORRES', 'email' => 'ana2@example.test', 'telefono' => '900000002']);

        $this->actingAs($admin)->get(route('clientes.report'))
            ->assertOk()
            ->assertSee('Reporte de clientes')
            ->assertSee('Cumplen hoy')
            ->assertSee('🎂 Hoy', false)
            ->assertSee('Mismo nombre')
            ->assertSee('Sin visitas en 90 días');
    }
}
