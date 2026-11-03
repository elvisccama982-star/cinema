<?php

namespace Database\Seeders;

use App\Models\Sucursal;
use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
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

        $adminUser = User::firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'admin',
                'username' => 'admin',
                'password' => Hash::make('12345678'),
                'email_verified_at' => now(),
                'activo' => true,
                'sucursal_id' => $sucursalPrincipal->id,
            ]
        );
        $adminUser->forceFill([
            'username' => $adminUser->username ?: 'admin',
            'sucursal_id' => $adminUser->sucursal_id ?: $sucursalPrincipal->id,
        ])->save();
        $adminUser->syncRoles([$roleAdmin]);

        $rolePersonal = Role::findOrCreate('personal', 'web');
        $rolePersonal->syncPermissions(RoleCatalog::defaultRolePermissions()['personal']);

        $personalUser = User::firstOrCreate(
            ['email' => 'personal@admin.com'],
            [
                'name' => 'personal',
                'username' => 'personal',
                'password' => Hash::make('12345678'),
                'email_verified_at' => now(),
                'activo' => true,
                'sucursal_id' => $sucursalPrincipal->id,
            ]
        );
        $personalUser->forceFill([
            'username' => $personalUser->username ?: 'personal',
            'sucursal_id' => $personalUser->sucursal_id ?: $sucursalPrincipal->id,
        ])->save();
        $personalUser->syncRoles([$rolePersonal]);
    }
}
