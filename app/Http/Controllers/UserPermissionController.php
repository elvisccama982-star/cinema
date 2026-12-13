<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use App\Support\RoleCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserPermissionController extends Controller
{
    public function index(Request $request)
    {
        $this->requireAnyPermission(['users.edit']);

        $actor = auth()->user();
        $usersQuery = User::with(['roles', 'permissions'])->orderBy('name');

        if (! $actor->hasRole('super-admin')) {
            $usersQuery->whereDoesntHave('roles', function ($query) {
                $query->where('name', 'super-admin');
            });
        }

        if (! $actor->hasAnyRole(['admin', 'super-admin'])) {
            $usersQuery->whereDoesntHave('roles', function ($query) {
                $query->where('name', 'admin');
            });
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $usersQuery->where(function ($builder) use ($search) {
                $builder->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        // Un rol inexistente en la dirección haría fallar la consulta
        if ($request->filled('rol') && Role::where('name', $request->input('rol'))->exists()) {
            $usersQuery->role($request->input('rol'));
        }

        if ($request->filled('estado')) {
            $usersQuery->where('activo', $request->input('estado') === 'activos');
        }

        $users = $usersQuery->paginate(12)->withQueryString();
        $selectedUser = $this->resolveSelectedUser($request, $users);
        $selectedRoleNames = $selectedUser?->roles->pluck('name')->all() ?? [];
        $selectedPrimaryRole = RoleCatalog::primaryRoleNameFor($selectedRoleNames);
        $selectedExtraRoles = RoleCatalog::extraRoleNamesFor($selectedRoleNames);
        $selectedDirectPermissions = RoleCatalog::normalizePermissions(
            $selectedUser?->permissions->pluck('name')->all() ?? []
        );
        $effectivePermissions = RoleCatalog::normalizePermissions(
            $selectedUser?->getAllPermissions()->pluck('name')->all() ?? []
        );

        $groupedPermissionSummary = collect(RoleCatalog::groupedPermissions())
            ->map(function (array $permissions, string $group) use ($effectivePermissions) {
                return [
                    'group' => $group,
                    'enabled' => count(array_intersect($permissions, $effectivePermissions)),
                    'total' => count($permissions),
                ];
            })
            ->filter(fn ($item) => $item['enabled'] > 0)
            ->values();

        $recentAuditLogs = $selectedUser
            ? AuditLog::with('actor')
                ->where('subject_type', User::class)
                ->where('subject_id', $selectedUser->id)
                ->latest()
                ->take(8)
                ->get()
            : collect();

        $assignableRoles = $this->rolesAsignables()->load('permissions');

        return view('usuarios.permissions', [
            'users' => $users,
            'selectedUser' => $selectedUser,
            'esPropiaCuenta' => $selectedUser?->id === $actor->id,
            'soloLectura' => $selectedUser?->id === $actor->id && ! $actor->hasRole('super-admin'),
            'assignableRoles' => $assignableRoles,
            'rolePermissions' => $assignableRoles->mapWithKeys(fn (Role $role) => [
                $role->name => RoleCatalog::normalizePermissions($role->permissions->pluck('name')->all()),
            ])->all(),
            'groupedPermissions' => RoleCatalog::groupedPermissions(),
            'roleDescriptions' => RoleCatalog::roleDescriptions(),
            'selectedPrimaryRole' => $selectedPrimaryRole,
            'selectedExtraRoles' => $selectedExtraRoles,
            'selectedDirectPermissions' => $selectedDirectPermissions,
            'effectivePermissions' => $effectivePermissions,
            'groupedPermissionSummary' => $groupedPermissionSummary,
            'recentAuditLogs' => $recentAuditLogs,
            'roleFilters' => Role::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->requireAnyPermission(['users.edit']);

        if (! $this->canManageTargetUser($user)) {
            return redirect()
                ->route('usuarios.permissions.index', ['user' => $user->id])
                ->with('error', 'No puedes editar permisos de ese usuario.');
        }

        $actor = auth()->user();

        // Nadie se amplía sus propios permisos; un super-admin ya los tiene todos
        if ($user->id === $actor->id && ! $actor->hasRole('super-admin')) {
            return redirect()
                ->route('usuarios.permissions.index', ['user' => $user->id])
                ->with('error', 'No puedes cambiar tus propios permisos. Pídeselo a otro administrador.');
        }

        $allowedRoles = $this->rolesAsignables()->pluck('name')->values();

        $data = $request->validate([
            'primary_role' => ['required', 'string', Rule::in($allowedRoles->all())],
            'extra_roles' => ['nullable', 'array'],
            'extra_roles.*' => ['string', Rule::in($allowedRoles->all())],
            'direct_permissions' => ['nullable', 'array'],
            'direct_permissions.*' => ['string', Rule::in(RoleCatalog::currentPermissions())],
            'codigo_admin' => ['required', 'string'],
        ], [], [
            'primary_role' => 'rol principal',
            'codigo_admin' => 'código admin',
        ]);

        $volver = fn (string $mensaje) => redirect()
            ->route('usuarios.permissions.index', ['user' => $user->id])
            ->withInput($request->except('codigo_admin'))
            ->with('error', $mensaje);

        if (! AdminCodeGuard::validate($data['codigo_admin'])) {
            return $volver(AdminCodeGuard::errorMessage());
        }

        $roles = array_values(array_unique(array_filter(array_merge(
            [$data['primary_role']],
            array_diff($data['extra_roles'] ?? [], [$data['primary_role']])
        ))));

        if (in_array('super-admin', $roles, true) && ! $actor->hasRole('super-admin')) {
            return $volver('Solo un super-admin puede asignar ese rol.');
        }

        if (in_array('admin', $roles, true) && ! $actor->hasAnyRole(['admin', 'super-admin'])) {
            return $volver('Solo un administrador puede asignar el rol admin.');
        }

        // Sin un super-admin activo nadie podría administrar roles ni el código admin
        $esUltimoSuperAdmin = $user->hasRole('super-admin')
            && ! User::role('super-admin')->where('activo', true)->whereKeyNot($user->id)->exists();

        if ($esUltimoSuperAdmin && ! in_array('super-admin', $roles, true)) {
            return $volver('Es el único super-admin activo: asigna ese rol a otra persona antes de quitárselo.');
        }

        $pedidos = array_merge($this->permisosDeRoles($roles), $data['direct_permissions'] ?? []);

        if ($this->permisosNoOtorgables($pedidos, $user->getAllPermissions()->pluck('name')->all()) !== []) {
            return $volver('Estás dando permisos que tu cuenta no tiene, así que no se pueden guardar.');
        }

        $beforeRoles = $user->roles->pluck('name')->sort()->values()->all();
        $beforePermissions = RoleCatalog::normalizePermissions($user->permissions->pluck('name')->all());

        $user->syncRoles($roles);
        $user->syncPermissions(array_values(array_unique($data['direct_permissions'] ?? [])));

        AuditLogger::log(
            'users.permissions.updated',
            $user,
            [
                'before_roles' => $beforeRoles,
                'after_roles' => $user->roles()->pluck('name')->sort()->values()->all(),
                'before_direct_permissions' => $beforePermissions,
                'after_direct_permissions' => RoleCatalog::normalizePermissions($user->permissions()->pluck('name')->all()),
                'target_user_id' => $user->id,
                'target_user_email' => $user->email,
            ],
            'Actualizó los roles y permisos del usuario.'
        );

        return redirect()
            ->route('usuarios.permissions.index', ['user' => $user->id])
            ->with('success', 'Permisos del usuario actualizados correctamente.');
    }

    private function resolveSelectedUser(Request $request, $users): ?User
    {
        $selectedUserId = $request->integer('user');

        if ($selectedUserId) {
            $selectedUser = User::with(['roles', 'permissions'])->find($selectedUserId);

            if ($selectedUser && $this->canManageTargetUser($selectedUser)) {
                return $selectedUser;
            }
        }

        return $users->first();
    }
}
