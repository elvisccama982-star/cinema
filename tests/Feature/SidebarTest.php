<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_sections_without_visible_options_are_not_shown(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/profile')
            ->assertOk()
            ->assertDontSee('hp-nav-heading">Usuarios y seguridad', false)
            ->assertDontSee('hp-nav-heading">Ajustes', false);
    }

    public function test_footer_links_to_profile_and_logout(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Ana Prueba']))
            ->get('/profile')
            ->assertSee('sb-user__link', false)
            ->assertSee('Ana Prueba')
            ->assertSee('sb-user__out', false);
    }

    public function test_menu_only_uses_mapped_icons(): void
    {
        $menu = \App\Support\SidebarMenuBuilder::build();
        $grupos = collect($menu)->filter(fn ($item) => isset($item['icon']));

        $this->assertNotEmpty($grupos);
        $grupos->each(fn ($item) => $this->assertStringNotContainsString('bi-circle-fill', $item['icon'], $item['text']));
    }
}
