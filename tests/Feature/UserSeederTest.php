<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_users_get_random_passwords_that_must_be_changed(): void
    {
        $this->seed(UserSeeder::class);

        foreach (['admin', 'personal'] as $username) {
            $user = User::where('username', $username)->firstOrFail();
            $this->assertFalse(Hash::check('12345678', $user->password));
            $this->assertTrue((bool) $user->force_password_change);
        }
    }

    public function test_seeding_again_keeps_the_password_the_user_chose(): void
    {
        $this->seed(UserSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $admin->forceFill(['password' => Hash::make('una-clave-propia'), 'force_password_change' => false])->save();

        $this->seed(UserSeeder::class);

        $admin->refresh();
        $this->assertTrue(Hash::check('una-clave-propia', $admin->password));
        $this->assertFalse((bool) $admin->force_password_change);
    }
}
