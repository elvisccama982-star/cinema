<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_open_the_registration_screen(): void
    {
        $this->get('/register')->assertRedirect('/login');
    }

    public function test_users_without_permission_cannot_register_others(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/register', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'role' => 'super-admin',
            ])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }
}
