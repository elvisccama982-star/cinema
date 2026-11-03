<?php

namespace Tests\Feature;

use App\Models\CompanySetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CompanySettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Cache::forget('company_settings.current');
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));

        return $user;
    }

    private function guardar(array $datos, ?User $user = null)
    {
        return $this->actingAs($user ?? $this->admin())
            ->from('/configuracion/empresa')
            ->put('/configuracion/empresa', $datos + ['company_name' => 'Cine Estación SAC']);
    }

    public function test_requires_permission(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/configuracion/empresa')
            ->assertForbidden();
    }

    public function test_saving_shows_a_confirmation(): void
    {
        $this->actingAs($this->admin())
            ->from('/configuracion/empresa')
            ->followingRedirects()
            ->put('/configuracion/empresa', ['company_name' => 'Cine Estación SAC', 'primary_color' => '159FBE'])
            ->assertOk()
            ->assertSee('se guardaron correctamente');

        $this->assertSame('#159fbe', CompanySetting::current()->primary_color);
    }

    public function test_website_without_protocol_is_accepted(): void
    {
        $this->guardar(['website' => 'cineestacion.pe'])->assertSessionHasNoErrors();

        $this->assertSame('https://cineestacion.pe', CompanySetting::current()->website);
    }

    public function test_ruc_must_have_eleven_digits(): void
    {
        $this->guardar(['ruc' => '123'])->assertSessionHasErrors('ruc');
        $this->guardar(['ruc' => '20123456789'])->assertSessionHasNoErrors();
    }

    public function test_replacing_the_logo_deletes_the_previous_file(): void
    {
        $admin = $this->admin();

        $this->guardar(['logo' => UploadedFile::fake()->image('a.png', 100, 40)], $admin);
        $primero = CompanySetting::current()->logo_path;
        Storage::disk('public')->assertExists($primero);

        $this->guardar(['logo' => UploadedFile::fake()->image('b.png', 100, 40)], $admin);
        $segundo = CompanySetting::current()->logo_path;

        $this->assertNotSame($primero, $segundo);
        Storage::disk('public')->assertMissing($primero);
        Storage::disk('public')->assertExists($segundo);
    }

    public function test_logo_can_be_removed(): void
    {
        $admin = $this->admin();

        $this->guardar(['logo' => UploadedFile::fake()->image('a.png')], $admin);
        $ruta = CompanySetting::current()->logo_path;

        $this->guardar(['remove_logo' => 1], $admin);

        $this->assertNull(CompanySetting::current()->logo_path);
        Storage::disk('public')->assertMissing($ruta);
    }

    public function test_changes_are_audited(): void
    {
        $this->guardar(['phone' => '987 654 321']);

        $this->assertDatabaseHas('audit_logs', ['action' => 'company.updated']);
    }

    public function test_pdf_logo_keeps_its_proportions(): void
    {
        $this->guardar(['logo' => UploadedFile::fake()->image('ancho.png', 400, 100)]);

        $this->assertSame('width: 88px; height: 22px;', CompanySetting::current()->pdf_logo_style);
    }
}
