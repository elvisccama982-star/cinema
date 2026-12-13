<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespuestaWeb;
use App\Http\Controllers\AccessLogController;
use App\Http\Controllers\AdminCodeController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CompanySettingController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SucursalController;
use App\Models\AccessLog;
use App\Models\AdminCode;
use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\Sucursal;
use App\Models\User;
use App\Support\AdminCodeGuard;
use App\Support\RoleCatalog;
use App\Support\TopNotificationCenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

/**
 * Roles, sucursales, código admin, datos de la empresa y notificaciones para la app.
 * Las escrituras pasan por los controladores web para usar exactamente sus reglas.
 */
class AdminSistemaApiController extends Controller
{
    use RespuestaWeb;

    // ---------- Roles ----------

    public function roles(): JsonResponse
    {
        $this->requireAnyPermission(['roles.view']);
        $descripciones = RoleCatalog::roleDescriptions();

        return response()->json([
            'success' => true,
            'data' => Role::withCount(['users', 'permissions'])->with('permissions:id,name')->orderBy('name')->get()->map(fn (Role $r) => [
                'id' => $r->id,
                'nombre' => $r->name,
                'descripcion' => $descripciones[$r->name] ?? null,
                'usuarios' => (int) $r->users_count,
                'permisos' => $r->permissions->pluck('name')->values(),
                'de_sistema' => $r->name === 'super-admin' || RoleCatalog::isSystemRole($r->name),
            ]),
            'grupos' => collect(RoleCatalog::groupedPermissions())->map(fn ($permisos, $grupo) => [
                'nombre' => $grupo,
                'permisos' => collect($permisos)->map(fn ($p) => ['clave' => $p, 'nombre' => RoleCatalog::permissionLabel($p)])->values(),
            ])->values(),
        ]);
    }

    public function guardarRol(Request $request): JsonResponse
    {
        return $this->aJson(app(RoleController::class)->store($request), 'Rol creado.');
    }

    public function actualizarRol(Request $request, Role $role): JsonResponse
    {
        return $this->aJson(app(RoleController::class)->update($request, $role), 'Rol actualizado.');
    }

    public function eliminarRol(Role $role): JsonResponse
    {
        return $this->aJson(app(RoleController::class)->destroy($role), 'Rol eliminado.');
    }

    // ---------- Sucursales ----------

    public function sucursales(): JsonResponse
    {
        $this->requireAnyPermission(['users.view', 'users.edit']);

        return response()->json([
            'success' => true,
            'sin_sucursal' => User::whereNull('sucursal_id')->count(),
            'data' => Sucursal::withCount('users')->orderBy('name')->get()->map(fn (Sucursal $s) => [
                'id' => $s->id, 'nombre' => $s->name, 'codigo' => $s->code, 'direccion' => $s->address,
                'activa' => (bool) $s->active, 'usuarios' => (int) $s->users_count,
            ]),
        ]);
    }

    public function guardarSucursal(Request $request): JsonResponse
    {
        return $this->aJson(app(SucursalController::class)->store($request), 'Sucursal creada.');
    }

    public function actualizarSucursal(Request $request, Sucursal $sucursal): JsonResponse
    {
        return $this->aJson(app(SucursalController::class)->update($request, $sucursal), 'Sucursal actualizada.');
    }

    public function eliminarSucursal(Sucursal $sucursal): JsonResponse
    {
        return $this->aJson(app(SucursalController::class)->destroy($sucursal), 'Sucursal eliminada.');
    }

    // ---------- Código admin ----------

    public function codigoAdmin(): JsonResponse
    {
        $user = auth()->user();
        abort_unless($user && ($user->hasAnyRole(['admin', 'super-admin']) || $user->can('admin_code.view')), 403);
        $codigo = AdminCode::first();

        // Nunca se envía el código: solo si existe y cuándo cambió
        return response()->json(['success' => true, 'data' => [
            'configurado' => (bool) $codigo,
            'actualizado' => $codigo?->updated_at?->timezone('America/Lima')->toIso8601String(),
            'puede_cambiar' => $user->hasAnyRole(['admin', 'super-admin']),
        ]]);
    }

    public function cambiarCodigoAdmin(Request $request): JsonResponse
    {
        // En el celular siempre se pide el código actual, también al super-admin:
        // un teléfono perdido con la sesión abierta no debe poder cambiarlo.
        if (AdminCode::exists() && ! AdminCodeGuard::validate($request->input('codigo_actual'))) {
            return response()->json(['success' => false, 'message' => AdminCodeGuard::errorMessage()], 422);
        }

        return $this->aJson(app(AdminCodeController::class)->store($request), 'Código actualizado.');
    }

    // ---------- Datos de la empresa ----------

    public function empresa(): JsonResponse
    {
        $this->requireAnyPermission(['users.edit']);
        $e = CompanySetting::current();

        return response()->json(['success' => true, 'data' => [
            'company_name' => $e->company_name, 'trade_name' => $e->trade_name, 'ruc' => $e->ruc,
            'phone' => $e->phone, 'email' => $e->email, 'website' => $e->website, 'address' => $e->address,
            'footer_note' => $e->footer_note, 'primary_color' => $e->primary_color, 'logo' => $e->logo_url,
        ]]);
    }

    public function actualizarEmpresa(Request $request): JsonResponse
    {
        return $this->aJson(app(CompanySettingController::class)->update($request), 'Datos de la empresa guardados.');
    }

    // ---------- Notificaciones ----------

    public function notificaciones(): JsonResponse
    {
        $centro = TopNotificationCenter::build(auth()->user());

        return response()->json(['success' => true, 'data' => [
            'cantidad' => $centro['count'],
            'urgente' => $centro['urgente'],
            'avisos' => collect($centro['items'])->map(fn ($a) => [
                'titulo' => $a['title'] ?? '', 'mensaje' => $a['message'] ?? '', 'tono' => $a['tone'] ?? 'info', 'cantidad' => (int) ($a['count'] ?? 0),
            ])->values(),
        ]]);
    }
}
