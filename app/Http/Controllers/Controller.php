<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

abstract class Controller
{
    /** Registros por página pedidos por el cliente, con tope para que no pueda sobrecargar el servidor. */
    protected function porPagina(Request $request, int $defecto = 20, int $maximo = 100): int
    {
        return min(max($request->integer('per_page', $defecto), 1), $maximo);
    }

    protected function isApiRequest(?Request $request = null): bool
    {
        $request ??= request();

        return $request->expectsJson() || $request->is('api/*');
    }

    protected function userCan(string $ability): bool
    {
        $user = auth()->user();

        return $user ? $user->can($ability) : false;
    }

    protected function userCanAny(array $abilities): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        foreach ($abilities as $ability) {
            if ($user->can($ability)) {
                return true;
            }
        }

        return false;
    }

    protected function requireAnyPermission(array $abilities): void
    {
        if (! $this->userCanAny($abilities)) {
            if ($this->isApiRequest()) {
                abort(response()->json([
                    'success' => false,
                    'message' => 'No tienes permiso para realizar esta accion.',
                ], 403));
            }

            abort(response()->view('errors.access-denied', [], 403));
        }
    }

    /**
     * Roles que este usuario puede asignar a otros, incluidos los creados en "Crear rol".
     */
    protected function rolesAsignables(): Collection
    {
        $actor = auth()->user();
        $excluidos = [];

        if (! $actor->hasRole('super-admin')) {
            $excluidos[] = 'super-admin';
        }

        if (! $actor->hasAnyRole(['admin', 'super-admin'])) {
            $excluidos[] = 'admin';
        }

        return Role::query()
            ->whereNotIn('name', $excluidos)
            ->orderBy('name')
            ->get();
    }

    /**
     * Permisos pedidos que el usuario no puede otorgar porque su propia cuenta no los tiene.
     * Sin esto, quien gestiona usuarios o roles podría darse más acceso del que tiene.
     */
    protected function permisosNoOtorgables(array $pedidos, array $yaConcedidos = []): array
    {
        $actor = auth()->user();

        if ($actor->hasRole('super-admin')) {
            return [];
        }

        return array_values(array_diff($pedidos, $yaConcedidos, $actor->getAllPermissions()->pluck('name')->all()));
    }

    /**
     * Permisos que dan estos roles, para comprobar qué se está otorgando al asignarlos.
     */
    protected function permisosDeRoles(array $roles): array
    {
        return Role::with('permissions')
            ->whereIn('name', $roles)
            ->get()
            ->flatMap(fn (Role $role) => RoleCatalog::normalizePermissions($role->permissions->pluck('name')->all()))
            ->unique()
            ->values()
            ->all();
    }

    protected function canManageTargetUser(User $target): bool
    {
        $actor = auth()->user();

        if (! $actor) {
            return false;
        }

        if ($actor->hasRole('super-admin')) {
            return true;
        }

        if ($target->hasRole('super-admin')) {
            return false;
        }

        if ($target->hasRole('admin') && ! $actor->hasAnyRole(['admin'])) {
            return false;
        }

        if ($actor->hasRole('personal') && ! $actor->hasAnyRole(['admin'])) {
            return ! $target->hasAnyRole(['admin', 'super-admin']);
        }

        return true;
    }
}
