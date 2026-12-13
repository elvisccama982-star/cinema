<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespuestaWeb;
use App\Http\Controllers\UserController;
use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

/** Usuarios desde la app: las acciones pasan por las mismas funciones de la web. */
class UsuarioApiController extends UserController
{
    use RespuestaWeb;

    public function lista(Request $request): JsonResponse
    {
        $filtro = (string) $request->query('filtro', 'todos');
        $busqueda = trim((string) $request->query('q', ''));
        $rol = $request->query('rol');

        $consulta = User::with(['roles', 'sucursal'])
            ->withCount(['mobileTokens as sesiones_moviles' => fn ($q) => $q->active()])
            ->orderBy('created_at', 'desc')
            ->when($filtro === 'activos', fn ($q) => $q->where('activo', true))
            ->when($filtro === 'inactivos', fn ($q) => $q->where('activo', false))
            ->when($filtro === 'super-admins', fn ($q) => $q->role('super-admin'))
            ->when($filtro === 'bloqueados', fn ($q) => $q->bloqueados())
            ->when($filtro === 'cambio-clave', fn ($q) => $q->where('force_password_change', true))
            ->when($rol && Role::where('name', $rol)->exists(), fn ($q) => $q->role($rol))
            ->when($busqueda !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%$busqueda%")->orWhere('email', 'like', "%$busqueda%")->orWhere('username', 'like', "%$busqueda%")));

        $pagina = $consulta->paginate(min(50, max(5, $request->integer('por_pagina', 20))));
        $pagina->getCollection()->transform(fn (User $u) => $this->datos($u));

        return response()->json([
            'success' => true,
            'totales' => [
                'todos' => User::count(),
                'activos' => User::where('activo', true)->count(),
                'inactivos' => User::where('activo', false)->count(),
                'super_admins' => User::role('super-admin')->count(),
                'bloqueados' => User::bloqueados()->count(),
                'cambio_clave' => User::where('force_password_change', true)->count(),
            ],
            'data' => $pagina,
        ]);
    }

    /** Roles y sucursales que el usuario actual puede asignar. */
    public function formulario(): JsonResponse
    {
        $descripciones = RoleCatalog::roleDescriptions();

        return response()->json([
            'success' => true,
            'data' => [
                'roles' => collect($this->rolesDisponibles())->map(fn ($r) => [
                    'nombre' => $r->name,
                    'descripcion' => $descripciones[$r->name] ?? null,
                ])->values(),
                'sucursales' => collect($this->sucursalesDisponibles())->map(fn ($s) => ['id' => $s->id, 'nombre' => $s->name])->values(),
            ],
        ]);
    }

    public function ficha(User $user): JsonResponse
    {
        $user->load(['roles', 'sucursal'])->loadCount(['mobileTokens as sesiones_moviles' => fn ($q) => $q->active()]);

        return response()->json(['success' => true, 'data' => $this->datos($user) + [
            'puede_gestionar' => $this->canManageTargetUser($user),
        ]]);
    }

    public function guardar(Request $request): JsonResponse
    {
        return $this->aJson(parent::store($request), 'Usuario creado.');
    }

    public function actualizar(Request $request, int $id): JsonResponse
    {
        return $this->aJson(parent::update($request, $id), 'Usuario actualizado.');
    }

    public function estado(Request $request, int $id): JsonResponse
    {
        return $this->aJson(parent::cambiarEstado($request, $id));
    }

    public function desbloquearCuenta(Request $request, User $user): JsonResponse
    {
        return $this->aJson(parent::desbloquear($request, $user), 'Cuenta desbloqueada.');
    }

    public function quitarVerificacion(Request $request, User $user): JsonResponse
    {
        return $this->aJson(parent::quitarDosPasos($request, $user));
    }

    public function claveTemporal(Request $request, User $user): JsonResponse
    {
        return $this->aJson(parent::resetPassword($request, $user), 'Clave temporal asignada.');
    }

    public function cerrarSesionesMoviles(Request $request, User $user): JsonResponse
    {
        return $this->aJson(parent::revokeMobileTokens($request, $user));
    }

    public function eliminar(Request $request, User $user): JsonResponse
    {
        return $this->aJson(parent::destroy($request, $user), 'Usuario eliminado.');
    }

    private function datos(User $u): array
    {
        $roles = $u->roles->pluck('name')->all();

        return [
            'id' => $u->id,
            'nombre' => $u->name,
            'usuario' => $u->username,
            'email' => $u->email,
            'foto' => $u->foto ? asset('storage/' . $u->foto) : null,
            'rol' => RoleCatalog::primaryRoleNameFor($roles),
            'roles' => $roles,
            'sucursal_id' => $u->sucursal_id,
            'sucursal' => $u->sucursal?->name,
            'activo' => (bool) $u->activo,
            'bloqueado' => $u->estaBloqueado(),
            'dos_pasos' => $u->tieneDosPasos(),
            'cambio_clave' => (bool) $u->force_password_change,
            'sesiones_moviles' => (int) ($u->sesiones_moviles ?? 0),
            'ultimo_ingreso' => $u->last_login_at?->timezone('America/Lima')->toIso8601String(),
            'creado' => $u->created_at?->timezone('America/Lima')->toIso8601String(),
        ];
    }
}
