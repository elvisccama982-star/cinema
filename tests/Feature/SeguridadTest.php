<?php

namespace Tests\Feature;

use App\Models\AdminCode;
use App\Models\AuditLog;
use App\Models\Cliente;
use App\Models\User;
use App\Support\AdminCodeGuard;
use App\Support\RespaldoBaseDatos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SeguridadTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));

        return $user;
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('admin', 'web'));

        return $user;
    }

    private function cliente(array $datos = []): Cliente
    {
        return Cliente::create($datos + ['dni' => '12345678', 'nombre_completo' => 'Ana Secreta', 'nombre' => 'Ana Secreta', 'email' => 'ana@cine.test', 'fecha_nacimiento' => '1990-05-20']);
    }

    private function consultar(array $datos)
    {
        return $this->post('/portal-cliente', $datos);
    }

    // ---------- Portal ----------

    public function test_portal_does_not_show_data_with_only_the_dni(): void
    {
        $this->cliente();

        $this->get('/portal-cliente?dni=12345678')->assertOk()->assertDontSee('Ana Secreta');
        $this->consultar(['dni' => '12345678'])->assertOk()->assertDontSee('Ana Secreta');
    }

    public function test_portal_shows_data_with_the_correct_birthdate(): void
    {
        $this->cliente();

        $this->consultar(['dni' => '12345678', 'fecha_nacimiento' => '1990-05-20'])
            ->assertOk()
            ->assertSee('Ana Secreta')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_portal_does_not_reveal_whether_a_dni_is_a_client(): void
    {
        $this->cliente();
        $aviso = 'No pudimos verificar tus datos.';

        $this->consultar(['dni' => '12345678', 'fecha_nacimiento' => '2000-01-01'])->assertSee($aviso)->assertDontSee('Ana Secreta');
        $this->consultar(['dni' => '87654321', 'fecha_nacimiento' => '2000-01-01'])->assertSee($aviso);
    }

    public function test_portal_blocks_guessing_the_birthdate(): void
    {
        $this->cliente();

        foreach (range(1, 5) as $intento) {
            $this->consultar(['dni' => '12345678', 'fecha_nacimiento' => '2000-01-0' . $intento]);
        }

        $this->consultar(['dni' => '12345678', 'fecha_nacimiento' => '1990-05-20'])
            ->assertSee('Demasiados intentos')
            ->assertDontSee('Ana Secreta');
    }

    public function test_portal_client_without_birthdate_cannot_be_consulted(): void
    {
        $this->cliente(['fecha_nacimiento' => null]);

        $this->consultar(['dni' => '12345678', 'fecha_nacimiento' => '1990-05-20'])->assertDontSee('Ana Secreta');
    }

    // ---------- Código admin ----------

    public function test_admin_code_is_stored_encrypted(): void
    {
        AdminCode::create(['code' => 'clave-segura']);

        $guardado = DB::table('admin_codes')->value('code');
        $this->assertNotSame('clave-segura', $guardado);
        $this->assertTrue(Hash::isHashed($guardado));
        $this->assertTrue(AdminCodeGuard::validate('clave-segura'));
        $this->assertFalse(AdminCodeGuard::validate('otra-clave'));
    }

    public function test_old_plain_code_keeps_working_and_gets_encrypted(): void
    {
        DB::table('admin_codes')->insert(['code' => '1234', 'created_at' => now(), 'updated_at' => now()]);

        $this->assertFalse(AdminCodeGuard::validate('9999'));
        $this->assertTrue(AdminCodeGuard::validate('1234'));
        $this->assertTrue(Hash::isHashed(DB::table('admin_codes')->value('code')));
        $this->assertTrue(AdminCodeGuard::validate('1234'));
    }

    public function test_migration_encrypts_existing_codes(): void
    {
        DB::table('admin_codes')->insert(['code' => '1234', 'created_at' => now(), 'updated_at' => now()]);

        (require database_path('migrations/2026_11_03_000000_cifrar_codigo_admin.php'))->up();

        $this->assertTrue(Hash::check('1234', DB::table('admin_codes')->value('code')));
    }

    public function test_admin_code_locks_after_five_failures_even_with_the_right_code(): void
    {
        AdminCode::create(['code' => 'clave-segura']);
        $this->actingAs($this->admin());

        foreach (range(1, 5) as $intento) {
            $this->assertFalse(AdminCodeGuard::validate('mala'));
        }

        $this->assertFalse(AdminCodeGuard::validate('clave-segura'));
        $this->assertStringContainsString('Demasiados intentos', AdminCodeGuard::errorMessage());
        $this->assertSame(1, AuditLog::where('action', 'security.admin_code.locked')->count());
    }

    public function test_correct_code_resets_the_failure_count(): void
    {
        AdminCode::create(['code' => 'clave-segura']);
        $this->actingAs($this->admin());

        foreach (range(1, 4) as $intento) {
            AdminCodeGuard::validate('mala');
        }
        $this->assertTrue(AdminCodeGuard::validate('clave-segura'));

        foreach (range(1, 4) as $intento) {
            AdminCodeGuard::validate('mala');
        }
        $this->assertTrue(AdminCodeGuard::validate('clave-segura'));
    }

    public function test_new_code_needs_six_characters(): void
    {
        $this->actingAs($this->superAdmin())->post('/admin-codes', ['code' => '12345'])->assertSessionHasErrors('code');
        $this->actingAs($this->superAdmin())->post('/admin-codes', ['code' => '123456'])->assertSessionHas('success');

        $this->assertTrue(AdminCodeGuard::validate('123456'));
    }

    public function test_admin_must_know_the_current_code_to_change_it(): void
    {
        Permission::findOrCreate('admin_code.view', 'web');
        AdminCode::create(['code' => 'clave-actual']);
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin-codes', ['code' => 'clave-nueva', 'codigo_actual' => 'mala'])->assertSessionHasErrors('codigo_actual');
        $this->assertTrue(AdminCodeGuard::validate('clave-actual'));

        $this->actingAs($admin)->post('/admin-codes', ['code' => 'clave-nueva', 'codigo_actual' => 'clave-actual'])->assertSessionHas('success');
        $this->assertTrue(AdminCodeGuard::validate('clave-nueva'));
    }

    public function test_super_admin_can_reset_a_forgotten_code(): void
    {
        AdminCode::create(['code' => 'olvidada']);

        $this->actingAs($this->superAdmin())->post('/admin-codes', ['code' => 'clave-nueva'])->assertSessionHas('success');

        $this->assertTrue(AdminCodeGuard::validate('clave-nueva'));
    }

    // ---------- Respaldos ----------

    /** Simula mysqldump escribiendo el archivo que recibe. */
    private function fingirMysqldump(string $final = "-- Dump completed on 2026-11-03\n"): void
    {
        Process::fake(function ($proceso) use ($final) {
            $salida = collect($proceso->command)->first(fn ($parte) => str_starts_with($parte, '--result-file='));
            file_put_contents(substr($salida, strlen('--result-file=')), "CREATE TABLE x;\n" . $final);

            return Process::result();
        });
    }

    public function test_backup_creates_a_compressed_file_without_exposing_the_password(): void
    {
        Storage::fake('local');
        config(['database.connections.mysql.password' => 'clave-mysql']);
        $this->fingirMysqldump();

        $nombre = RespaldoBaseDatos::crear();

        Storage::disk('local')->assertExists('backups/' . $nombre);
        $this->assertStringEndsWith('.sql.gz', $nombre);
        $this->assertStringContainsString('CREATE TABLE', gzdecode(Storage::disk('local')->get('backups/' . $nombre)));
        Process::assertRan(fn ($proceso) => ! str_contains(implode(' ', (array) $proceso->command), 'clave-mysql'));
    }

    public function test_incomplete_dump_is_rejected(): void
    {
        Storage::fake('local');
        $this->fingirMysqldump('-- cortado');

        $this->expectException(\RuntimeException::class);

        try {
            RespaldoBaseDatos::crear();
        } finally {
            $this->assertSame([], Storage::disk('local')->files('backups'));
        }
    }

    public function test_old_backups_are_removed_but_the_latest_stays(): void
    {
        Storage::fake('local');
        $disco = Storage::disk('local');

        foreach (['respaldo_a.sql.gz' => 40, 'respaldo_b.sql.gz' => 30, 'respaldo_c.sql.gz' => 2] as $nombre => $dias) {
            $disco->put('backups/' . $nombre, 'x');
            touch($disco->path('backups/' . $nombre), now()->subDays($dias)->getTimestamp());
        }
        $disco->put('backups/respaldo_viejo.json', 'x');
        touch($disco->path('backups/respaldo_viejo.json'), now()->subDays(90)->getTimestamp());

        RespaldoBaseDatos::limpiarAntiguos();

        $disco->assertMissing('backups/respaldo_a.sql.gz');
        $disco->assertMissing('backups/respaldo_b.sql.gz');
        $disco->assertExists('backups/respaldo_c.sql.gz');
        $disco->assertExists('backups/respaldo_viejo.json');

        $disco->delete('backups/respaldo_c.sql.gz');
        $disco->put('backups/respaldo_unico.sql.gz', 'x');
        touch($disco->path('backups/respaldo_unico.sql.gz'), now()->subDays(100)->getTimestamp());
        RespaldoBaseDatos::limpiarAntiguos();
        $disco->assertExists('backups/respaldo_unico.sql.gz');
    }

    public function test_backup_screen_generates_and_lists_the_file(): void
    {
        Storage::fake('local');
        $this->fingirMysqldump();
        Permission::findOrCreate('admin_code.view', 'web');
        AdminCode::create(['code' => 'clave-segura']);
        $admin = $this->superAdmin();

        $this->actingAs($admin)->post('/respaldos', ['codigo_admin' => 'clave-segura'])->assertSessionHas('success');
        $archivo = basename(Storage::disk('local')->files('backups')[0]);

        $this->actingAs($admin)->get('/respaldos')->assertOk()->assertSee($archivo);
        $this->actingAs($admin)->get('/respaldos/' . $archivo)->assertOk();
    }

    public function test_backup_is_scheduled_daily(): void
    {
        $eventos = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events());

        $this->assertTrue($eventos->contains(fn ($evento) => str_contains((string) $evento->command, 'respaldo:crear')));
    }
}
