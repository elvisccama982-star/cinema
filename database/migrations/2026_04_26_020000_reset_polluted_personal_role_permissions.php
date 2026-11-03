<?php

use App\Support\RoleCatalog;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $role = Role::query()->where('name', 'personal')->with('permissions')->first();

        if (! $role) {
            return;
        }

        $currentPermissions = $role->permissions->pluck('name')->sort()->values()->all();
        $pollutedPermissions = collect([
            'categories.create',
            'categories.delete',
            'categories.edit',
            'movies.create',
            'movies.delete',
            'movies.edit',
            'movies.view',
            'products.create',
            'products.delete',
            'products.edit',
            'rooms.create',
            'rooms.delete',
            'rooms.edit',
            'users.create',
            'users.delete',
            'users.edit',
            'users.view',
        ])->sort()->values()->all();

        if ($currentPermissions !== $pollutedPermissions) {
            return;
        }

        $role->syncPermissions(RoleCatalog::defaultRolePermissions()['personal']);
    }

    public function down(): void
    {
        // No se revierte para no reintroducir el estado corrupto.
    }
};
