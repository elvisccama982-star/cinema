<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SupervisionAlertsTest extends TestCase
{
    use RefreshDatabase;

    private function supervisor(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']));

        return $user;
    }

    public function test_requires_permission(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/supervision/alertas')
            ->assertForbidden();
    }

    public function test_page_without_alerts_says_everything_is_fine(): void
    {
        $this->actingAs($this->supervisor())
            ->get('/supervision/alertas')
            ->assertOk()
            ->assertSee('Todo en orden');
    }

    public function test_stock_threshold_matches_the_products_screen(): void
    {
        Producto::create(['nombre' => 'Con cuatro', 'precio' => 1, 'stock' => 4]);
        Producto::create(['nombre' => 'Con cinco', 'precio' => 1, 'stock' => 5]);

        $this->actingAs($this->supervisor())
            ->get('/supervision/alertas')
            ->assertSee('Con cuatro')
            ->assertDontSee('Con cinco');
    }

    public function test_open_cash_hours_are_shown_as_whole_numbers(): void
    {
        $user = $this->supervisor();
        Caja::create([
            'user_id' => $user->id,
            'monto_apertura' => 0,
            'fecha_apertura' => now('America/Lima')->subHours(30)->subMinutes(17),
            'estado' => 'abierta',
        ]);

        $this->actingAs($user)
            ->get('/supervision/alertas')
            ->assertSee('1 d 6 h');
    }

    public function test_deactivated_accounts_are_not_listed_with_high_permissions(): void
    {
        $bloqueado = $this->supervisor();
        $bloqueado->update(['name' => 'Cuenta desactivada', 'activo' => false]);

        $this->actingAs($this->supervisor())
            ->get('/supervision/alertas')
            ->assertDontSee('Cuenta desactivada');
    }

    public function test_invalid_summary_reopens_the_form_with_the_error(): void
    {
        $this->actingAs($this->supervisor())
            ->from('/supervision/alertas')
            ->followingRedirects()
            ->post('/supervision/alertas/enviar', ['destinatario' => 'a@b.com', 'observacion' => 'corta', 'codigo_admin' => 'x'])
            ->assertSee('al-form-error', false)
            ->assertSee('Nota debe tener al menos 8 caracteres.')
            ->assertSee('a@b.com');
    }
}
