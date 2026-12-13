<?php

namespace Database\Seeders;

use App\Models\Sucursal;
use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sucursalPrincipal = Sucursal::firstOrCreate(
            ['code' => 'principal'],
            [
                'name' => 'Sucursal Principal',
                'address' => 'Pendiente de configurar',
                'active' => true,
            ]
        );

        foreach (RoleCatalog::allPermissions() as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        $roleAdmin = Role::findOrCreate('super-admin', 'web');
        $roleAdmin->syncPermissions(RoleCatalog::defaultRolePermissions()['super-admin']);

        $clave = Str::password(14, symbols: false);
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'admin',
                'username' => 'admin',
                'password' => Hash::make($clave),
                'email_verified_at' => now(),
                'activo' => true,
                'sucursal_id' => $sucursalPrincipal->id,
            ]
        );
        $this->entregarClave($adminUser, $clave);
        $adminUser->forceFill([
            'username' => $adminUser->username ?: 'admin',
            'sucursal_id' => $adminUser->sucursal_id ?: $sucursalPrincipal->id,
        ])->save();
        $adminUser->syncRoles([$roleAdmin]);

        $rolePersonal = Role::findOrCreate('personal', 'web');
        $rolePersonal->syncPermissions(RoleCatalog::defaultRolePermissions()['personal']);

        $clave = Str::password(14, symbols: false);
        $personalUser = User::firstOrCreate(
            ['email' => 'personal@admin.com'],
            [
                'name' => 'personal',
                'username' => 'personal',
                'password' => Hash::make($clave),
                'email_verified_at' => now(),
                'activo' => true,
                'sucursal_id' => $sucursalPrincipal->id,
            ]
        );
        $this->entregarClave($personalUser, $clave);
        $personalUser->forceFill([
            'username' => $personalUser->username ?: 'personal',
            'sucursal_id' => $personalUser->sucursal_id ?: $sucursalPrincipal->id,
        ])->save();
        $personalUser->syncRoles([$rolePersonal]);
    }

    /**
     * Cada instalación recibe una clave distinta: se muestra una sola vez en la consola
     * y hay que cambiarla en el primer ingreso. Si el usuario ya existía, no se toca.
     */
    private function entregarClave(User $user, string $clave): void
    {
        if (! $user->wasRecentlyCreated) {
            return;
        }

        $user->forceFill(['force_password_change' => true])->save();
        $this->command?->warn("Usuario {$user->username} creado. Clave temporal: {$clave} (anótala, no se volverá a mostrar)");
    }
}
