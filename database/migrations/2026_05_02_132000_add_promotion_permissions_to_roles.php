<?php

use App\Support\RoleCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        foreach (RoleCatalog::currentPermissions() as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        foreach (RoleCatalog::defaultRolePermissions() as $roleName => $permissions) {
            $role = Role::findByName($roleName, 'web');

            foreach ($permissions as $permissionName) {
                if (! $role->hasPermissionTo($permissionName)) {
                    $role->givePermissionTo($permissionName);
                }
            }
        }
    }

    public function down(): void
    {
        $permissions = [
            'promotions.view',
            'promotions.create',
            'promotions.edit',
            'promotions.delete',
            'promotions.apply',
        ];

        foreach (Role::all() as $role) {
            foreach ($permissions as $permission) {
                if ($role->hasPermissionTo($permission)) {
                    $role->revokePermissionTo($permission);
                }
            }
        }

        Permission::whereIn('name', $permissions)->delete();
    }
};
