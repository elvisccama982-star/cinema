<?php

namespace App\Support;

class RoleCatalog
{
    public static function currentPermissions(): array
    {
        return collect(self::groupedPermissions())
            ->flatten()
            ->values()
            ->unique()
            ->all();
    }

    public static function groupedPermissions(): array
    {
        return [
            'Usuarios' => [
                'users.view',
                'users.create',
                'users.edit',
                'users.delete',
            ],
            'Roles' => [
                'roles.view',
                'roles.create',
                'roles.edit',
                'roles.delete',
            ],
            'Clientes' => [
                'clients.view',
                'clients.create',
                'clients.edit',
                'clients.delete',
                'clients.report',
            ],
            'Promociones' => [
                'promotions.view',
                'promotions.create',
                'promotions.edit',
                'promotions.delete',
                'promotions.apply',
            ],
            'Películas' => [
                'movies.view',
                'movies.create',
                'movies.edit',
                'movies.delete',
            ],
            'Categorías' => [
                'categories.view',
                'categories.create',
                'categories.edit',
                'categories.delete',
            ],
            'Salas' => [
                'rooms.view',
                'rooms.create',
                'rooms.edit',
                'rooms.delete',
            ],
            'Productos' => [
                'products.view',
                'products.create',
                'products.edit',
                'products.delete',
            ],
            'Servicios' => [
                'services.view',
                'services.create',
                'services.edit',
                'services.charge',
                'services.delete',
            ],
            'Ventas' => [
                'sales.view',
                'sales.create',
                'sales.edit',
                'sales.charge',
                'sales.delete',
            ],
            'Caja' => [
                'cash.view',
                'cash.open',
                'cash.close',
            ],
            'Reportes' => [
                'reports.view',
            ],
            'Supervisión' => [
                'supervision.view',
            ],
            'Código admin' => [
                'admin_code.view',
            ],
            'Auditoría' => [
                'audit.view',
            ],
        ];
    }

    public static function permissionLabel(string $permission): string
    {
        $especiales = [
            'clients.report' => 'Ver reportes',
            'promotions.apply' => 'Aplicar códigos',
            'cash.view' => 'Ver caja',
            'cash.open' => 'Abrir caja',
            'cash.close' => 'Cerrar caja',
            'reports.view' => 'Ver reportes',
            'supervision.view' => 'Ver panel y alertas',
            'admin_code.view' => 'Ver código admin',
            'audit.view' => 'Ver auditoría',
        ];

        $acciones = [
            'view' => 'Ver',
            'create' => 'Crear',
            'edit' => 'Editar',
            'delete' => 'Eliminar',
            'charge' => 'Cobrar',
        ];

        return $especiales[$permission]
            ?? $acciones[substr(strrchr($permission, '.') ?: '', 1)]
            ?? ucfirst(str_replace(['.', '_'], ' ', $permission));
    }

    /** Permisos que dan control sobre cuentas, roles o el código admin. */
    public static function sensitivePermissions(): array
    {
        return [
            'users.create',
            'users.edit',
            'users.delete',
            'roles.create',
            'roles.edit',
            'roles.delete',
            'admin_code.view',
        ];
    }

    public static function roleDescriptions(): array
    {
        return [
            'super-admin' => 'Control total del sistema, seguridad, usuarios y permisos.',
            'admin' => 'Gestión integral de módulos operativos, catálogo, caja y reportes.',
            'supervisor' => 'Panel solo lectura con alertas operativas, control del turno y reportes por responsable.',
            'cajero' => 'Cobros, ventas, servicios y flujo de caja.',
            'catalogo' => 'Gestión de películas, categorías, salas y productos.',
            'almacen' => 'Control de productos, categorías de productos y stock sin tocar caja ni usuarios.',
            'reportes' => 'Consulta reportes, ingresos y resúmenes sin editar catálogos.',
            'personal' => 'Acceso operativo básico. Puede quedarse en solo lectura o ampliarse según tu flujo.',
        ];
    }

    public static function systemRoles(): array
    {
        return array_keys(self::defaultRolePermissions());
    }

    public static function isSystemRole(string $roleName): bool
    {
        return in_array($roleName, self::systemRoles(), true);
    }

    public static function displayRoleName(string $roleName): string
    {
        $conTilde = ['catalogo' => 'Catálogo', 'almacen' => 'Almacén'];

        return $conTilde[$roleName] ?? ucfirst(str_replace('-', ' ', $roleName));
    }

    public static function legacyPermissions(): array
    {
        return [
            'ver usuarios',
            'crear usuario',
            'ver peliculas',
            'crear peliculas',
            'ver codigo admin',
        ];
    }

    public static function allPermissions(): array
    {
        return array_values(array_unique(array_merge(self::currentPermissions(), self::legacyPermissions())));
    }

    public static function defaultRolePermissions(): array
    {
        return [
            'super-admin' => self::currentPermissions(),
            'admin' => self::expandPermissions([
                'users.view',
                'users.create',
                'users.edit',
                'users.delete',
                'roles.view',
                'roles.create',
                'roles.edit',
                'roles.delete',
                'clients.view',
                'clients.create',
                'clients.edit',
                'clients.delete',
                'clients.report',
                'promotions.view',
                'promotions.create',
                'promotions.edit',
                'promotions.delete',
                'promotions.apply',
                'movies.view',
                'movies.create',
                'movies.edit',
                'movies.delete',
                'categories.view',
                'categories.create',
                'categories.edit',
                'categories.delete',
                'rooms.view',
                'rooms.create',
                'rooms.edit',
                'rooms.delete',
                'products.view',
                'products.create',
                'products.edit',
                'products.delete',
                'services.view',
                'services.create',
                'services.edit',
                'services.charge',
                'services.delete',
                'sales.view',
                'sales.create',
                'sales.edit',
                'sales.charge',
                'sales.delete',
                'cash.view',
                'cash.open',
                'cash.close',
                'reports.view',
                'supervision.view',
                'admin_code.view',
                'audit.view',
            ]),
            'supervisor' => self::expandPermissions([
                'supervision.view',
                'reports.view',
                'clients.view',
                'clients.report',
                'promotions.view',
                'sales.view',
                'services.charge',
                'services.view',
                'cash.view',
                'products.view',
                'audit.view',
            ]),
            'cajero' => self::expandPermissions([
                'clients.view',
                'clients.create',
                'clients.edit',
                'promotions.apply',
                'services.view',
                'services.create',
                'services.edit',
                'services.charge',
                'sales.view',
                'sales.create',
                'sales.charge',
                'cash.view',
                'cash.open',
                'cash.close',
            ]),
            'catalogo' => self::expandPermissions([
                'movies.view',
                'movies.create',
                'movies.edit',
                'movies.delete',
                'categories.view',
                'categories.create',
                'categories.edit',
                'categories.delete',
                'rooms.view',
                'rooms.create',
                'rooms.edit',
                'rooms.delete',
                'products.view',
                'products.create',
                'products.edit',
                'products.delete',
            ]),
            'almacen' => self::expandPermissions([
                'products.view',
                'products.create',
                'products.edit',
                'products.delete',
            ]),
            'reportes' => self::expandPermissions([
                'clients.view',
                'clients.report',
                'promotions.view',
                'reports.view',
                'cash.view',
                'services.view',
                'sales.view',
            ]),
            'personal' => self::expandPermissions([
                'clients.view',
                'clients.create',
                'promotions.apply',
                'services.view',
                'sales.view',
            ]),
        ];
    }

    public static function manageableRoleOptions(bool $includeSuperAdmin = false): array
    {
        $roles = array_keys(self::defaultRolePermissions());

        if (! $includeSuperAdmin) {
            $roles = array_values(array_filter($roles, fn ($role) => $role !== 'super-admin'));
        }

        return $roles;
    }

    public static function roleOrder(): array
    {
        return [
            'super-admin',
            'personal',
            'admin',
            'supervisor',
            'cajero',
            'catalogo',
            'almacen',
            'reportes',
        ];
    }

    public static function primaryRoleNameFor(array $roleNames): ?string
    {
        $roles = array_values(array_unique($roleNames));

        foreach (self::roleOrder() as $roleName) {
            if (in_array($roleName, $roles, true)) {
                return $roleName;
            }
        }

        return $roles[0] ?? null;
    }

    public static function extraRoleNamesFor(array $roleNames): array
    {
        $primaryRole = self::primaryRoleNameFor($roleNames);

        if (! $primaryRole) {
            return [];
        }

        return array_values(array_filter(
            array_values(array_unique($roleNames)),
            fn ($roleName) => $roleName !== $primaryRole
        ));
    }

    public static function normalizePermissions(array $permissions): array
    {
        $normalized = $permissions;

        if (in_array('ver usuarios', $permissions, true)) {
            $normalized[] = 'users.view';
        }

        if (in_array('crear usuario', $permissions, true)) {
            $normalized[] = 'users.create';
        }

        if (in_array('ver peliculas', $permissions, true)) {
            $normalized[] = 'movies.view';
        }

        if (in_array('crear peliculas', $permissions, true)) {
            $normalized[] = 'movies.create';
        }

        if (in_array('ver codigo admin', $permissions, true)) {
            $normalized[] = 'admin_code.view';
        }

        return array_values(array_unique($normalized));
    }

    public static function expandPermissions(array $permissions): array
    {
        return array_values(array_unique($permissions));
    }

    public static function legacyPermissionUpgradeMap(): array
    {
        return [
            'ver usuarios' => ['users.view'],
            'crear usuario' => ['users.create'],
            'ver peliculas' => ['movies.view'],
            'crear peliculas' => ['movies.create'],
            'ver codigo admin' => ['admin_code.view'],
        ];
    }
}
