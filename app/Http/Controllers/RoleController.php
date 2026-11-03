<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use App\Support\RoleCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index()
    {
        $this->requireAnyPermission(['roles.view']);

        $roles = Role::withCount(['users', 'permissions'])
            ->with('permissions')
            ->orderBy('name')
            ->get();

        $personalUsersQuery = User::with('roles')
            ->role('personal')
            ->orderBy('name');

        if (! auth()->user()->hasRole('super-admin')) {
            $personalUsersQuery->whereDoesntHave('roles', function ($query) {
                $query->where('name', 'super-admin');
            });
        }

        return view('roles.index', [
            'roles' => $roles,
            'groupedPermissions' => RoleCatalog::groupedPermissions(),
            'roleDescriptions' => RoleCatalog::roleDescriptions(),
            'personalUsers' => $personalUsersQuery->get(),
            'assignablePersonalRoles' => $this->assignablePersonalRoles(),
        ]);
    }

    public function create()
    {
        $this->requireAnyPermission(['roles.create']);

        return view('roles.create', [
            'role' => new Role(['name' => '']),
            'groupedPermissions' => RoleCatalog::groupedPermissions(),
            'selectedPermissions' => [],
            'roleDescriptions' => RoleCatalog::roleDescriptions(),
            'baseRoles' => $this->baseRoles(),
        ]);
    }

    public function store(Request $request)
    {
        $this->requireAnyPermission(['roles.create']);

        $this->normalizeName($request);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:60',
                'alpha_dash',
                Rule::unique('roles', 'name'),
            ],
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in(RoleCatalog::currentPermissions())],
        ], [], ['name' => 'nombre del rol']);

        $this->ensureCanGrant($data['permissions'] ?? []);

        $role = Role::create([
            'name' => $data['name'],
            'guard_name' => 'web',
        ]);

        $role->syncPermissions(array_values(array_unique($data['permissions'] ?? [])));

        AuditLogger::log(
            'roles.created',
            $role,
            [
                'permissions' => $role->permissions()->pluck('name')->sort()->values()->all(),
            ],
            'Creó un nuevo rol.'
        );

        return redirect()
            ->route('roles.index')
            ->with('success', 'Rol creado correctamente.');
    }

    public function edit(Role $role)
    {
        $this->requireAnyPermission(['roles.edit']);

        return view('roles.edit', [
            'role' => $role,
            'groupedPermissions' => RoleCatalog::groupedPermissions(),
            'selectedPermissions' => RoleCatalog::normalizePermissions($role->permissions->pluck('name')->all()),
            'roleDescriptions' => RoleCatalog::roleDescriptions(),
        ]);
    }

    public function update(Request $request, Role $role)
    {
        $this->requireAnyPermission(['roles.edit']);

        if ($role->name === 'super-admin' && ! auth()->user()->hasRole('super-admin')) {
            abort(403);
        }

        $this->normalizeName($request);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:60',
                'alpha_dash',
                Rule::unique('roles', 'name')->ignore($role->id),
            ],
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in(RoleCatalog::currentPermissions())],
        ], [], ['name' => 'nombre del rol']);

        $beforePermissions = $role->permissions->pluck('name')->sort()->values()->all();

        $this->ensureCanGrant($data['permissions'] ?? [], $beforePermissions);
        $beforeName = $role->name;

        if (RoleCatalog::isSystemRole($role->name) && $role->name !== $data['name']) {
            return redirect()
                ->back()
                ->withErrors([
                    'name' => 'Los roles base del sistema no pueden renombrarse.',
                ])
                ->withInput();
        }

        $role->update(['name' => $data['name']]);
        $role->syncPermissions(array_values(array_unique($data['permissions'] ?? [])));

        AuditLogger::log(
            'roles.updated',
            $role,
            [
                'before_name' => $beforeName,
                'after_name' => $role->name,
                'before_permissions' => $beforePermissions,
                'after_permissions' => $role->permissions()->pluck('name')->sort()->values()->all(),
            ],
            'Actualizó el rol y sus permisos.'
        );

        return redirect()
            ->route('roles.index')
            ->with('success', 'Rol actualizado correctamente.');
    }

    public function destroy(Role $role)
    {
        $this->requireAnyPermission(['roles.delete']);

        request()->validate([
            'codigo_admin' => 'required|string',
        ]);

        if (! AdminCodeGuard::validate(request('codigo_admin'))) {
            return redirect()
                ->route('roles.index')
                ->with('error', AdminCodeGuard::errorMessage());
        }

        if ($role->name === 'super-admin' || RoleCatalog::isSystemRole($role->name)) {
            return redirect()
                ->route('roles.index')
                ->with('error', 'Los roles base del sistema no pueden eliminarse.');
        }

        if ($role->users()->exists()) {
            return redirect()
                ->route('roles.index')
                ->with('error', 'No puedes eliminar un rol que todavía tiene usuarios asignados.');
        }

        AuditLogger::log(
            'roles.deleted',
            $role,
            [
                'permissions' => $role->permissions->pluck('name')->sort()->values()->all(),
            ],
            'Eliminó un rol personalizado.'
        );

        $role->delete();

        return redirect()
            ->route('roles.index')
            ->with('success', 'Rol eliminado correctamente.');
    }

    public function updatePersonalUserRoles(Request $request, Role $role)
    {
        $this->requireAnyPermission(['roles.edit']);

        if ($role->name !== 'personal') {
            abort(404);
        }

        $allowedRoles = $this->assignablePersonalRoles()->pluck('name')->values();

        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', Rule::in($allowedRoles->all())],
            'codigo_admin' => ['required', 'string'],
        ]);

        if (! AdminCodeGuard::validate($data['codigo_admin'])) {
            return redirect()
                ->route('roles.index')
                ->with('error', AdminCodeGuard::errorMessage());
        }

        $user = User::with('roles')->findOrFail($data['user_id']);

        if (! $user->hasRole('personal')) {
            return redirect()
                ->route('roles.index')
                ->with('error', 'El usuario seleccionado no pertenece al rol personal.');
        }

        if (! $this->canManageTargetUser($user)) {
            return redirect()
                ->route('roles.index')
                ->with('error', 'No puedes modificar los roles de ese usuario.');
        }

        $selectedRoles = array_values(array_unique($data['roles'] ?? []));

        if ($this->permisosNoOtorgables($this->permisosDeRoles($selectedRoles), $user->getAllPermissions()->pluck('name')->all()) !== []) {
            return redirect()
                ->route('roles.index')
                ->with('error', 'Ese rol da permisos que tu cuenta no tiene, así que no puedes asignarlo.');
        }

        $beforeRoles = $user->roles->pluck('name')->sort()->values()->all();
        $user->syncRoles(array_values(array_unique(array_merge(['personal'], $selectedRoles))));

        AuditLogger::log(
            'roles.personal.assignment.updated',
            $user,
            [
                'before_roles' => $beforeRoles,
                'after_roles' => $user->roles()->pluck('name')->sort()->values()->all(),
                'target_user_id' => $user->id,
                'target_user_email' => $user->email,
            ],
            'Actualizó roles complementarios de un usuario personal.'
        );

        return redirect()
            ->route('roles.index')
            ->with('success', 'Roles actualizados para ' . $user->name . '.');
    }

    // "Cajero Nocturno" y "cajero-nocturno" son el mismo rol: así no se crean duplicados parecidos.
    private function normalizeName(Request $request): void
    {
        $request->merge(['name' => Str::slug((string) $request->input('name'))]);
    }

    // Sin esto, quien gestiona roles podría darse permisos que su cuenta no tiene.
    private function ensureCanGrant(array $permissions, array $alreadyInRole = []): void
    {
        $missing = $this->permisosNoOtorgables($permissions, $alreadyInRole);

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'permissions' => 'No puedes otorgar permisos que tu cuenta no tiene (' . count($missing) . ').',
            ]);
        }
    }

    private function baseRoles(): array
    {
        return Role::with('permissions')
            ->where('name', '!=', 'super-admin')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Role $role) => [$role->name => array_values(array_intersect(
                RoleCatalog::normalizePermissions($role->permissions->pluck('name')->all()),
                RoleCatalog::currentPermissions()
            ))])
            ->all();
    }

    private function assignablePersonalRoles()
    {
        return $this->rolesAsignables()
            ->reject(fn (Role $role) => in_array($role->name, ['personal', 'super-admin'], true))
            ->values();
    }
}
