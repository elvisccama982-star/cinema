<?php

use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $map = RoleCatalog::legacyPermissionUpgradeMap();

        Role::with('permissions')->get()->each(function (Role $role) use ($map) {
            $this->upgradeAssignablePermissions($role, $map);
        });

        User::with('permissions')->get()->each(function (User $user) use ($map) {
            $this->upgradeAssignablePermissions($user, $map);
        });
    }

    public function down(): void
    {
        // No se restauran permisos legacy para evitar volver al comportamiento ambiguo.
    }

    private function upgradeAssignablePermissions($model, array $map): void
    {
        $permissionNames = $model->permissions->pluck('name')->all();
        $toAdd = [];
        $toRemove = [];

        foreach ($map as $legacyPermission => $modernPermissions) {
            if (! in_array($legacyPermission, $permissionNames, true)) {
                continue;
            }

            if (count(array_intersect($modernPermissions, $permissionNames)) === 0) {
                $toAdd = array_merge($toAdd, $modernPermissions);
            }

            $toRemove[] = $legacyPermission;
        }

        $toAdd = array_values(array_unique($toAdd));
        $toRemove = array_values(array_unique($toRemove));

        if ($toAdd !== []) {
            $model->givePermissionTo($toAdd);
        }

        if ($toRemove !== []) {
            $model->revokePermissionTo($toRemove);
        }
    }
};
