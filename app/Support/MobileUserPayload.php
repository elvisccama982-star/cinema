<?php

namespace App\Support;

use App\Models\MobileApiToken;
use App\Models\User;

class MobileUserPayload
{
    public static function build(User $user, ?MobileApiToken $token = null): array
    {
        $roleNames = $user->roles->pluck('name')->values()->all();
        $permissionNames = $user->getAllPermissions()->pluck('name')->sort()->values()->all();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'foto_url' => $user->foto ? $user->foto_url : null,
            'activo' => (bool) $user->activo,
            'bloqueado' => (bool) $user->locked_at,
            'force_password_change' => (bool) $user->force_password_change,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'primary_role' => RoleCatalog::primaryRoleNameFor($roleNames),
            'primary_role_display' => $user->roles->isNotEmpty()
                ? RoleCatalog::displayRoleName((string) RoleCatalog::primaryRoleNameFor($roleNames))
                : null,
            'roles' => $roleNames,
            'roles_display' => array_map([RoleCatalog::class, 'displayRoleName'], $roleNames),
            'permissions' => $permissionNames,
            'modules' => self::resolveModules($permissionNames),
            'mobile_session' => $token ? [
                'id' => $token->id,
                'device_name' => $token->name,
                'device_id' => $token->device_id,
                'platform' => $token->platform,
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'expires_at' => $token->expires_at?->toIso8601String(),
            ] : null,
        ];
    }

    private static function resolveModules(array $permissions): array
    {
        $modules = [];

        foreach ($permissions as $permission) {
            $module = explode('.', (string) $permission)[0] ?? null;

            if ($module) {
                $modules[] = $module;
            }
        }

        return array_values(array_unique($modules));
    }
}
