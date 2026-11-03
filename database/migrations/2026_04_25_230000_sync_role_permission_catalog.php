<?php

use App\Support\RoleCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        foreach (RoleCatalog::allPermissions() as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        foreach (RoleCatalog::defaultRolePermissions() as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $currentPermissions = $role->permissions->pluck('name')->all();
            $missingPermissions = array_values(array_diff($permissions, $currentPermissions));

            if ($missingPermissions !== []) {
                $role->givePermissionTo($missingPermissions);
            }
        }
    }

    public function down(): void
    {
        // No eliminamos roles ni permisos para no afectar configuraciones existentes.
    }
};
