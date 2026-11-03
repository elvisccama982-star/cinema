<?php

namespace Tests\Feature;

use App\Models\AdminCode;
use App\Models\PromotionCode;
use App\Models\PromotionRedemption;
use App\Models\User;
use App\Support\PromotionCodeEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PromotionsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('super-admin', 'web'));

        return $user;
    }

    private function cupon(string $codigo, array $datos = []): PromotionCode
    {
        return PromotionCode::create($datos + [
            'code' => $codigo,
            'name' => 'Promo ' . $codigo,
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'applies_to' => 'both',
            'active' => true,
        ]);
    }

    private function uso(PromotionCode $cupon): void
    {
        PromotionCodeEngine::consume($cupon, [
            'applies_to' => 'services',
            'original_amount' => 10,
            'discount_amount' => 1,
            'final_amount' => 9,
        ]);
    }

    private function datos(array $extra = []): array
    {
        return $extra + [
            'code' => 'CINE10',
            'name' => 'Promo',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'applies_to' => 'both',
            'active' => 1,
        ];
    }

    private function codigosListados(string $url, User $usuario): array
    {
        return $this->actingAs($usuario)->get($url)->viewData('promotionCodes')->pluck('code')->all();
    }

    public function test_requires_permission(): void
    {
        $this->actingAs(User::factory()->create())->get('/promociones')->assertForbidden();
    }

    public function test_real_status_is_shown_instead_of_just_active(): void
    {
        $this->cupon('NORMAL');
        $this->cupon('VENCIDO', ['ends_at' => now('America/Lima')->subDay()]);
        $this->cupon('FUTURO', ['starts_at' => now('America/Lima')->addDay()]);
        $this->cupon('PAUSADO', ['active' => false]);
        $this->uso($this->cupon('AGOTADO', ['usage_limit' => 1]));

        $this->actingAs($this->admin())
            ->get('/promociones')
            ->assertOk()
            ->assertSeeInOrder(['Agotado', 'Pausado', 'Programado', 'Vencido', 'Disponible'])
            ->assertViewHas('stats', fn ($s) => $s['total'] === 5 && $s['active'] === 1);
    }

    public function test_available_filter_only_lists_usable_coupons(): void
    {
        $this->cupon('NORMAL');
        $this->cupon('VENCIDOX', ['ends_at' => now('America/Lima')->subDay()]);
        $this->uso($this->cupon('AGOTADOX', ['usage_limit' => 1]));

        $this->assertSame(['NORMAL'], $this->codigosListados('/promociones?status=active', $this->admin()));
    }

    public function test_exhausted_and_expiring_filters_work(): void
    {
        $this->cupon('NORMAL');
        $this->uso($this->cupon('AGOTADOX', ['usage_limit' => 1]));
        $this->cupon('PRONTOX', ['ends_at' => now('America/Lima')->addDays(2)]);
        $admin = $this->admin();

        $this->assertSame(['AGOTADOX'], $this->codigosListados('/promociones?status=exhausted', $admin));
        $this->assertSame(['PRONTOX'], $this->codigosListados('/promociones?status=expiring', $admin));
    }

    public function test_coupon_for_both_appears_when_filtering_by_services(): void
    {
        $this->cupon('AMBOSX', ['applies_to' => 'both']);
        $this->cupon('VENTASX', ['applies_to' => 'sales']);

        $this->actingAs($this->admin())
            ->get('/promociones?applies_to=services')
            ->assertSee('AMBOSX')
            ->assertDontSee('VENTASX');
    }

    public function test_code_is_normalized_and_invalid_characters_rejected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/promociones', $this->datos(['code' => ' cine10 ']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('promotion_codes', ['code' => 'CINE10']);

        $this->actingAs($admin)->post('/promociones', $this->datos(['code' => 'CON ESPACIO']))->assertSessionHasErrors('code');
        $this->actingAs($admin)->post('/promociones', $this->datos(['code' => 'cine10']))->assertSessionHasErrors('code');
    }

    public function test_zero_cap_is_rejected_because_it_would_cancel_the_discount(): void
    {
        $this->actingAs($this->admin())
            ->post('/promociones', $this->datos(['max_discount' => 0]))
            ->assertSessionHasErrors('max_discount');
    }

    public function test_edit_permission_alone_cannot_create(): void
    {
        Permission::findOrCreate('promotions.edit', 'web');
        $user = User::factory()->create();
        $user->givePermissionTo('promotions.edit');

        $this->actingAs($user)->get('/promociones/create')->assertForbidden();
        $this->actingAs($user)->post('/promociones', $this->datos())->assertForbidden();
    }

    public function test_saving_shows_a_confirmation(): void
    {
        $this->actingAs($this->admin())
            ->followingRedirects()
            ->post('/promociones', $this->datos())
            ->assertSee('Cupón creado correctamente.');
    }

    public function test_wrong_code_reopens_the_modal_with_the_error(): void
    {
        AdminCode::create(['code' => '1234']);
        $cupon = $this->cupon('BORRAR');

        $this->actingAs($this->admin())
            ->from('/promociones')
            ->followingRedirects()
            ->delete('/promociones/' . $cupon->id, [
                'codigo_admin' => 'mal',
                'observacion_seguridad' => 'Promo terminada',
                '_promotion_action' => url('/promociones/' . $cupon->id),
                '_promotion_code' => 'BORRAR',
                '_promotion_uses' => 0,
            ])
            ->assertSee('pr-form-error', false)
            ->assertSee('Código de administrador incorrecto.')
            ->assertSee('Promo terminada');

        $this->assertDatabaseHas('promotion_codes', ['id' => $cupon->id]);
    }

    public function test_used_coupon_is_deactivated_and_unused_is_deleted(): void
    {
        AdminCode::create(['code' => '1234']);
        $usado = $this->cupon('USADO');
        $this->uso($usado);
        $nuevo = $this->cupon('NUEVO');
        $admin = $this->admin();
        $datos = ['codigo_admin' => '1234', 'observacion_seguridad' => 'Promo terminada'];

        $this->actingAs($admin)->delete('/promociones/' . $usado->id, $datos)->assertSessionHas('success');
        $this->assertFalse($usado->fresh()->active);
        $this->assertSame(1, PromotionRedemption::count());

        $this->actingAs($admin)->delete('/promociones/' . $nuevo->id, $datos)->assertSessionHas('success');
        $this->assertDatabaseMissing('promotion_codes', ['id' => $nuevo->id]);
    }

    public function test_engine_messages_have_accents(): void
    {
        $this->expectExceptionMessage('El código promocional no existe.');

        PromotionCodeEngine::preview('NOEXISTE', 'services', 10);
    }
}
