<?php

namespace App\Http\Controllers;

use App\Mail\UserCredentialMail;
use App\Models\Sucursal;
use App\Models\User;
use App\Support\AccessLogger;
use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use App\Support\MailDelivery;
use App\Support\MailConfigurationGuard;
use App\Support\MobileTokenManager;
use App\Services\PeruDevsDniService;
use App\Support\RoleCatalog;
use App\Support\WhatsAppCloudApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    private const SECURITY_ADMIN_ROLES = ['admin', 'super-admin'];

    public function index(Request $request)
    {
        if (! $this->userCanAny(['users.view'])) {
            return view('errors.access-denied');
        }

        $filtro = $request->query('filtro', 'todos');
        $rolSeleccionado = $request->query('rol');
        $busqueda = trim((string) $request->query('q', ''));

        $baseQuery = User::with(['roles', 'sucursal'])
            ->withCount([
                'mobileTokens as active_mobile_tokens_count' => fn ($query) => $query->active(),
            ])
            ->orderBy('created_at', 'desc');
        $rolesDisponibles = Role::query()
            ->withCount('users')
            ->orderBy('name')
            ->get();

        $totales = [
            'todos' => User::count(),
            'activos' => User::where('activo', true)->count(),
            'inactivos' => User::where('activo', false)->count(),
            'super-admins' => User::role('super-admin')->count(),
            'bloqueados' => User::bloqueados()->count(),
            'cambio-clave' => User::where('force_password_change', true)->count(),
        ];

        $usuariosQuery = clone $baseQuery;

        if ($filtro === 'activos') {
            $usuariosQuery->where('activo', true);
        } elseif ($filtro === 'inactivos') {
            $usuariosQuery->where('activo', false);
        } elseif ($filtro === 'super-admins') {
            $usuariosQuery->role('super-admin');
        } elseif ($filtro === 'bloqueados') {
            $usuariosQuery->bloqueados();
        } elseif ($filtro === 'cambio-clave') {
            $usuariosQuery->where('force_password_change', true);
        } else {
            $filtro = 'todos';
        }

        if ($rolSeleccionado && $rolesDisponibles->contains('name', $rolSeleccionado)) {
            $usuariosQuery->role($rolSeleccionado);
        } else {
            $rolSeleccionado = null;
        }

        if ($busqueda !== '') {
            $like = '%' . $busqueda . '%';
            $usuariosQuery->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('username', 'like', $like);
            });
        }

        $usuarios = $usuariosQuery->paginate(10)->withQueryString();

        return view('usuarios.index', compact('usuarios', 'filtro', 'totales', 'rolesDisponibles', 'rolSeleccionado', 'busqueda'));
    }

    public function create()
    {
        if (! $this->userCanAny(['users.create'])) {
            return view('errors.access-denied');
        }

        return view('usuarios.create', [
            'roles' => $this->rolesDisponibles(),
            'sucursales' => $this->sucursalesDisponibles(),
            'roleDescriptions' => RoleCatalog::roleDescriptions(),
        ]);
    }

    public function lookupDni(Request $request, PeruDevsDniService $dniService)
    {
        if (! $this->userCanAny(['users.create'])) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para buscar DNI.',
            ], 403);
        }

        $validated = $request->validate([
            'dni' => ['required', 'digits:8'],
        ]);

        $dni = trim((string) $validated['dni']);
        $lookup = $dniService->lookup($dni);

        if (! ($lookup['success'] ?? false)) {
            $status = ($lookup['motivo'] ?? '') === 'provider_error' ? 503 : 404;

            return response()->json([
                'success' => false,
                'message' => $lookup['mensaje'] ?? 'No se pudo completar la busqueda del DNI.',
                'motivo' => $lookup['motivo'] ?? 'provider_error',
            ], $status);
        }

        $nombreCompleto = trim((string) ($lookup['nombre_completo'] ?? ''));
        $usernameSugerido = $this->suggestUsernameFromName($nombreCompleto);

        return response()->json([
            'success' => true,
            'data' => [
                'dni' => $dni,
                'nombre_completo' => $nombreCompleto,
                'username_sugerido' => $usernameSugerido,
                'fecha_nacimiento' => $lookup['fecha_nacimiento'] ?? null,
                'mensaje' => $lookup['mensaje'] ?? 'DNI encontrado.',
            ],
        ]);
    }

    public function store(Request $request)
    {
        if (! $this->userCanAny(['users.create'])) {
            return view('errors.access-denied');
        }

        $allowedRoles = $this->allowedRoleNames();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|alpha_dash|unique:users,username',
            'email' => 'required|string|email|max:255|unique:users',
            'sucursal_id' => 'required|exists:sucursales,id',
            'password' => 'required|string|min:8|confirmed',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'activo' => 'sometimes|boolean',
            'role' => ['required', Rule::in($allowedRoles)],
            'extra_roles' => 'nullable|array',
            'extra_roles.*' => ['string', Rule::in($allowedRoles)],
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $selectedRoles = $this->selectedRoles($request);

        if ($error = $this->roleAssignmentError($selectedRoles)) {
            return redirect()->back()
                ->with('error', $error)
                ->withInput();
        }

        try {
            $fotoPath = null;

            if ($request->hasFile('foto')) {
                $fotoPath = $request->file('foto')->store('profile-photos', 'public');
            }

            $user = User::create([
                'name' => $request->name,
                'username' => strtolower((string) $request->username),
                'sucursal_id' => $request->sucursal_id,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'foto' => $fotoPath,
                'activo' => $request->boolean('activo', true),
                'failed_login_attempts' => 0,
                'locked_at' => null,
                'force_password_change' => true,
                'password_changed_at' => null,
                'temporary_password_assigned_at' => now('America/Lima'),
            ]);

            $user->syncRoles($selectedRoles);

            AuditLogger::log(
                'users.created',
                $user,
                [
                    'roles' => $selectedRoles,
                    'target_user_id' => $user->id,
                    'target_user_email' => $user->email,
                    'force_password_change' => true,
                ],
                'Creo un nuevo usuario del sistema con clave temporal.'
            );

            return redirect()->route('usuarios.index')
                ->with('success', 'Usuario creado exitosamente');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error al crear el usuario: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function edit($id)
    {
        if (! $this->userCanAny(['users.edit'])) {
            return view('errors.access-denied');
        }

        $usuario = User::with(['roles', 'permissions'])->findOrFail($id);

        if (! $this->canManageTargetUser($usuario)) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No puedes editar ese usuario.');
        }

        $roleNames = $usuario->roles->pluck('name')->all();

        return view('usuarios.edit', [
            'usuario' => $usuario,
            'roles' => $this->rolesDisponibles(),
            'sucursales' => $this->sucursalesDisponibles($usuario->sucursal_id),
            'rolActual' => RoleCatalog::primaryRoleNameFor($roleNames),
            'rolesExtraActuales' => RoleCatalog::extraRoleNamesFor($roleNames),
            'roleDescriptions' => RoleCatalog::roleDescriptions(),
        ]);
    }

    public function update(Request $request, $id)
    {
        if (! $this->userCanAny(['users.edit'])) {
            return view('errors.access-denied');
        }

        $usuario = User::with('roles')->findOrFail($id);

        if (! $this->canManageTargetUser($usuario)) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No puedes editar ese usuario.');
        }

        $allowedRoles = $this->allowedRoleNames();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($usuario->id),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users')->ignore($usuario->id),
            ],
            'sucursal_id' => 'required|exists:sucursales,id',
            'password' => 'nullable|string|min:8|confirmed',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'activo' => 'sometimes|boolean',
            'role' => ['required', Rule::in($allowedRoles)],
            'extra_roles' => 'nullable|array',
            'extra_roles.*' => ['string', Rule::in($allowedRoles)],
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $selectedRoles = $this->selectedRoles($request);

        if ($error = $this->roleAssignmentError($selectedRoles, $usuario)) {
            return redirect()->back()
                ->with('error', $error)
                ->withInput();
        }

        try {
            $beforeRoles = $usuario->roles->pluck('name')->sort()->values()->all();

            $data = [
                'name' => $request->name,
                'username' => strtolower((string) $request->username),
                'sucursal_id' => $request->sucursal_id,
                'email' => $request->email,
                'activo' => $request->has('activo') ? $request->boolean('activo') : $usuario->activo,
            ];

            if ($request->filled('password')) {
                $data['password'] = Hash::make($request->password);
                $data['force_password_change'] = true;
                $data['password_changed_at'] = null;
                $data['temporary_password_assigned_at'] = now('America/Lima');
                $data['failed_login_attempts'] = 0;
                $data['locked_at'] = null;
            }

            if ($request->hasFile('foto')) {
                if ($usuario->foto && Storage::disk('public')->exists($usuario->foto)) {
                    Storage::disk('public')->delete($usuario->foto);
                }

                $data['foto'] = $request->file('foto')->store('profile-photos', 'public');
            }

            $usuario->update($data);
            $usuario->syncRoles($selectedRoles);

            if ($request->filled('password')) {
                MobileTokenManager::revokeUserTokens(
                    $usuario,
                    $request->user(),
                    'La clave del usuario fue actualizada desde gestion de usuarios.'
                );
            }

            AuditLogger::log(
                'users.updated',
                $usuario,
                [
                    'before_roles' => $beforeRoles,
                    'after_roles' => $selectedRoles,
                    'target_user_id' => $usuario->id,
                    'target_user_email' => $usuario->email,
                    'password_reset' => $request->filled('password'),
                ],
                'Actualizo datos generales del usuario.'
            );

            return redirect()->route('usuarios.index')
                ->with('success', 'Usuario actualizado exitosamente');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error al actualizar el usuario: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function destroy(Request $request, User $user)
    {
        if (! $this->userCanAny(['users.delete'])) {
            return view('errors.access-denied');
        }

        if (! $this->canManageTargetUser($user)) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No puedes eliminar ese usuario.');
        }

        if ((int) $user->id === (int) auth()->id()) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No puedes eliminar tu propio usuario.');
        }

        $request->validate([
            'codigo_admin' => 'required|string',
            'observacion_seguridad' => 'required|string|min:8|max:255',
        ], [
            'codigo_admin.required' => 'Ingresa el código admin.',
            'observacion_seguridad.required' => 'Ingresa el motivo de la eliminación.',
            'observacion_seguridad.min' => 'El motivo debe tener al menos 8 caracteres.',
        ]);

        if (! AdminCodeGuard::validate($request->codigo_admin)) {
            return redirect()->route('usuarios.index')
                ->with('error', AdminCodeGuard::errorMessage());
        }

        // Con historial operativo no se elimina: las cajas lo impiden en la BD y en servicios/ventas
        // se perdería quién los registró. Lo correcto es desactivarlo.
        $historial = collect([
            'cajas' => \App\Models\Caja::where('user_id', $user->id)->orWhere('closed_by', $user->id)->count(),
            'servicios' => \App\Models\Alquiler::where('user_id', $user->id)->count(),
            'ventas' => \App\Models\Venta::where('user_id', $user->id)->orWhere('charged_by', $user->id)->count(),
            'cobros' => \App\Models\Cobro::where('user_id', $user->id)->count(),
        ])->filter();

        if ($historial->isNotEmpty()) {
            $detalle = $historial->map(fn ($n, $tipo) => "{$n} {$tipo}")->implode(', ');

            return redirect()->route('usuarios.index')
                ->with('error', "No se puede eliminar a {$user->name}: tiene historial ({$detalle}). Desactívalo para quitarle el acceso.");
        }

        try {
            $foto = $user->foto;

            AuditLogger::log(
                'users.deleted',
                $user,
                [
                    'target_user_id' => $user->id,
                    'target_user_email' => $user->email,
                    'roles' => $user->roles->pluck('name')->values()->all(),
                    'observacion_seguridad' => $request->observacion_seguridad,
                ],
                'Elimino un usuario del sistema.'
            );

            AccessLogger::record(
                'account.deleted',
                [
                    'email' => $user->email,
                    'status' => 'danger',
                    'reason' => $request->observacion_seguridad,
                ],
                $user,
                $request->user()
            );

            $user->delete();

            // Borrar la foto solo cuando el usuario ya se eliminó
            if ($foto && Storage::disk('public')->exists($foto)) {
                Storage::disk('public')->delete($foto);
            }

            return redirect()->route('usuarios.index')
                ->with('success', 'Usuario eliminado correctamente');
        } catch (\Exception $e) {
            report($e);

            return redirect()->route('usuarios.index')
                ->with('error', 'No se pudo eliminar el usuario. Desactívalo si ya no debe ingresar al sistema.');
        }
    }

    public function cambiarEstado(Request $request, $id)
    {
        if (! $this->userCanAny(['users.edit'])) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para cambiar estados.',
            ], 403);
        }

        $request->validate([
            'activo' => 'required|boolean',
        ]);

        $usuario = User::with('roles')->find($id);

        if (! $usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado.',
            ], 404);
        }

        if (! $this->canManageTargetUser($usuario)) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes cambiar el estado de ese usuario.',
            ], 403);
        }

        $before = (bool) $usuario->activo;
        $usuario->activo = (bool) $request->activo;
        $usuario->save();

        $revokedMobileTokens = 0;

        if ($before && ! $usuario->activo) {
            $revokedMobileTokens = MobileTokenManager::revokeUserTokens(
                $usuario,
                $request->user(),
                'Cuenta inactivada desde gestion de usuarios.'
            );

            AccessLogger::record(
                'account.deactivated',
                [
                    'email' => $usuario->email,
                    'username' => $usuario->username,
                    'status' => 'danger',
                    'revoked_mobile_tokens' => $revokedMobileTokens,
                ],
                $usuario,
                $request->user()
            );
        }

        AuditLogger::log(
            'users.status.updated',
            $usuario,
            [
                'before' => $before,
                'after' => (bool) $usuario->activo,
                'target_user_id' => $usuario->id,
                'target_user_email' => $usuario->email,
            ],
            'Cambio el estado activo del usuario.'
        );

        return response()->json([
            'success' => true,
            'activo' => $usuario->activo,
            'message' => $usuario->activo
                ? 'Usuario activado correctamente.'
                : 'Usuario inactivado. Si tenia una sesion abierta, sera desconectado automaticamente.',
            'revoked_mobile_tokens' => $revokedMobileTokens,
        ]);
    }

    public function desbloquear(Request $request, User $user)
    {
        if (! $this->userCanAny(['users.edit'])) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No tienes permiso para desbloquear usuarios.');
        }

        if (! $this->actorCanManageSecurity()) {
            return redirect()->route('usuarios.index')
                ->with('error', 'Solo un administrador puede desbloquear usuarios.');
        }

        if (! $this->canManageTargetUser($user)) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No puedes desbloquear ese usuario.');
        }

        $request->validate([
            'codigo_admin' => 'required|string',
            'observacion_seguridad' => 'required|string|min:8|max:255',
        ]);

        if (! AdminCodeGuard::validate($request->codigo_admin)) {
            return back()->with('error', AdminCodeGuard::errorMessage());
        }

        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_at' => null,
        ])->save();

        AuditLogger::log(
            'users.unlocked',
            $user,
            [
                'target_user_id' => $user->id,
                'target_user_email' => $user->email,
                'observacion_seguridad' => $request->observacion_seguridad,
            ],
            'Desbloqueo una cuenta de usuario.'
        );

        AccessLogger::record(
            'account.unlocked',
            [
                'email' => $user->email,
                'status' => 'success',
                'reason' => $request->observacion_seguridad,
            ],
            $user,
            $request->user()
        );

        return back()
            ->with('success', 'Usuario desbloqueado correctamente.');
    }

    /** Para quien perdió su celular y sus códigos de recuperación. */
    public function quitarDosPasos(Request $request, User $user)
    {
        if (! $this->userCanAny(['users.edit']) || ! $this->actorCanManageSecurity() || ! $this->canManageTargetUser($user)) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No puedes quitar la verificación de ese usuario.');
        }

        $request->validate([
            'codigo_admin' => 'required|string',
            'observacion_seguridad' => 'required|string|min:8|max:255',
        ]);

        if (! AdminCodeGuard::validate($request->codigo_admin)) {
            return back()->with('error', AdminCodeGuard::errorMessage());
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();

        AuditLogger::log(
            'auth.two_factor.removed',
            $user,
            [
                'target_user_id' => $user->id,
                'target_user_email' => $user->email,
                'observacion_seguridad' => $request->observacion_seguridad,
            ],
            'Quitó Google Authenticator de una cuenta.'
        );

        AccessLogger::record(
            'account.two_factor.disabled',
            [
                'email' => $user->email,
                'status' => 'warning',
                'reason' => $request->observacion_seguridad,
            ],
            $user,
            $request->user()
        );

        return back()->with('success', 'Se quitó Google Authenticator de la cuenta.');
    }

    public function resetPassword(Request $request, User $user)
    {
        if (! $this->userCanAny(['users.edit'])) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No tienes permiso para resetear claves.');
        }

        if (! $this->actorCanManageSecurity()) {
            return redirect()->route('usuarios.index')
                ->with('error', 'Solo un administrador puede resetear claves.');
        }

        if (! $this->canManageTargetUser($user)) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No puedes resetear la clave de ese usuario.');
        }

        $validated = $request->validate([
            'temporary_password' => 'required|string|min:8|confirmed',
            'codigo_admin' => 'required|string',
            'observacion_seguridad' => 'required|string|min:8|max:255',
        ]);

        if (! AdminCodeGuard::validate($validated['codigo_admin'])) {
            return back()->with('error', AdminCodeGuard::errorMessage());
        }

        $this->assignTemporaryPassword($user, $validated['temporary_password']);

        AuditLogger::log(
            'users.password_reset',
            $user,
            [
                'target_user_id' => $user->id,
                'target_user_email' => $user->email,
                'observacion_seguridad' => $validated['observacion_seguridad'],
            ],
            'Reseteo la clave del usuario y dejo cambio obligatorio pendiente.'
        );

        AccessLogger::record(
            'password.reset',
            [
                'email' => $user->email,
                'status' => 'warning',
                'reason' => $validated['observacion_seguridad'],
            ],
            $user,
            $request->user()
        );

        return back()
            ->with('success', 'Clave temporal actualizada para ' . $user->name . '.');
    }

    public function sendCredentialsEmail(Request $request, User $user)
    {
        if (! $this->userCanAny(['users.edit'])) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No tienes permiso para enviar credenciales.');
        }

        if (! $this->actorCanManageSecurity()) {
            return redirect()->route('usuarios.index')
                ->with('error', 'Solo un administrador puede enviar credenciales por correo.');
        }

        if (! $this->canManageTargetUser($user)) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No puedes enviar credenciales a ese usuario.');
        }

        $request->validate([
            'codigo_admin' => 'required|string',
            'observacion_seguridad' => 'required|string|min:8|max:255',
        ]);

        if (! AdminCodeGuard::validate($request->codigo_admin)) {
            return back()->with('error', AdminCodeGuard::errorMessage());
        }

        if ($error = MailConfigurationGuard::errorMessage()) {
            return back()->with('error', $error);
        }

        $temporaryPassword = $this->generateTemporaryPassword();

        // La clave cambia solo si el correo salió: antes un fallo dejaba a la persona sin poder entrar
        try {
            MailDelivery::send(
                $user->email,
                new UserCredentialMail(
                    $user,
                    $temporaryPassword,
                    route('login')
                ),
                [
                    'action' => 'users.credentials_emailed',
                    'target_user_id' => $user->id,
                ]
            );
        } catch (\Throwable $exception) {
            return back()->with('error', MailDelivery::motivo($exception) . ' La clave de la persona no cambió.');
        }

        $this->assignTemporaryPassword($user, $temporaryPassword);

        AuditLogger::log(
            'users.credentials_emailed',
            $user,
            [
                'target_user_id' => $user->id,
                'target_user_email' => $user->email,
                'observacion_seguridad' => $request->observacion_seguridad,
            ],
            'Envio una nueva credencial temporal por correo.'
        );

        AccessLogger::record(
            'credentials.emailed',
            [
                'email' => $user->email,
                'status' => 'success',
                'reason' => $request->observacion_seguridad,
            ],
            $user,
            $request->user()
        );

        return back()->with('success', 'Credencial enviada al correo de ' . $user->name . '.');
    }

    public function sendCredentialsWhatsApp(Request $request, User $user, WhatsAppCloudApi $whatsApp): \Illuminate\Http\JsonResponse
    {
        if (! $this->userCanAny(['users.edit'])) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para enviar credenciales.',
            ], 403);
        }

        if (! $this->actorCanManageSecurity()) {
            return response()->json([
                'success' => false,
                'message' => 'Solo un administrador puede enviar credenciales por WhatsApp.',
            ], 403);
        }

        if (! $this->canManageTargetUser($user)) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes enviar credenciales a ese usuario.',
            ], 403);
        }

        $validated = $request->validate(
            [
                'phone_number' => 'required|string|max:25',
                'message' => 'required|string|max:4096',
                'codigo_admin' => 'required|string',
                'observacion_seguridad' => 'required|string|min:8|max:255',
            ],
            [
                'phone_number.required' => 'Ingresa el numero de WhatsApp.',
                'phone_number.max' => 'El numero de WhatsApp es demasiado largo.',
                'message.required' => 'Ingresa el mensaje que deseas enviar.',
                'message.max' => 'El mensaje supera el limite permitido por WhatsApp.',
                'codigo_admin.required' => 'Ingresa el codigo admin.',
                'observacion_seguridad.required' => 'Ingresa una observacion de seguridad.',
                'observacion_seguridad.min' => 'La observacion de seguridad debe tener al menos 8 caracteres.',
                'observacion_seguridad.max' => 'La observacion de seguridad no puede superar los 255 caracteres.',
            ],
            [
                'phone_number' => 'numero de WhatsApp',
                'message' => 'mensaje',
                'codigo_admin' => 'codigo admin',
                'observacion_seguridad' => 'observacion de seguridad',
            ]
        );

        if (! AdminCodeGuard::validate($validated['codigo_admin'])) {
            return response()->json([
                'success' => false,
                'message' => AdminCodeGuard::errorMessage(),
            ], 422);
        }

        if ($error = $whatsApp->configurationError()) {
            return response()->json([
                'success' => false,
                'message' => $error,
            ], 422);
        }

        $temporaryPassword = $this->generateTemporaryPassword();
        $finalMessage = $this->buildWhatsAppCredentialMessage(
            $validated['message'],
            $user,
            $temporaryPassword
        );

        try {
            $response = $whatsApp->sendTextMessage($validated['phone_number'], $finalMessage);
        } catch (\Throwable $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        $this->assignTemporaryPassword($user, $temporaryPassword);

        AuditLogger::log(
            'users.credentials_whatsapp_sent',
            $user,
            [
                'target_user_id' => $user->id,
                'target_user_email' => $user->email,
                'whatsapp_to' => $validated['phone_number'],
                'observacion_seguridad' => $validated['observacion_seguridad'],
                'meta_message_id' => data_get($response, 'messages.0.id'),
                'meta_message_status' => data_get($response, 'messages.0.message_status'),
            ],
            'Envio una nueva credencial temporal por WhatsApp.'
        );

        AccessLogger::record(
            'credentials.whatsapp-sent',
            [
                'email' => $user->email,
                'phone' => $validated['phone_number'],
                'status' => 'success',
                'reason' => $validated['observacion_seguridad'],
                'meta_message_id' => data_get($response, 'messages.0.id'),
                'meta_message_status' => data_get($response, 'messages.0.message_status'),
            ],
            $user,
            $request->user()
        );

        $metaMessageStatus = data_get($response, 'messages.0.message_status');
        $metaMessageId = data_get($response, 'messages.0.id');

        return response()->json([
            'success' => true,
            'message' => $metaMessageStatus
                ? 'Meta acepto el mensaje para ' . $user->name . ' con estado inicial "' . $metaMessageStatus . '".'
                : 'Meta acepto la solicitud de envio para ' . $user->name . '.',
            'meta_status' => $metaMessageStatus,
            'meta_message_id' => $metaMessageId,
        ]);
    }

    public function revokeMobileTokens(Request $request, User $user)
    {
        if (! $this->userCanAny(['users.edit'])) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No tienes permiso para gestionar accesos moviles.');
        }

        if (! $this->actorCanManageSecurity()) {
            return redirect()->route('usuarios.index')
                ->with('error', 'Solo un administrador puede revocar sesiones moviles.');
        }

        if (! $this->canManageTargetUser($user)) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No puedes revocar el acceso movil de ese usuario.');
        }

        $validated = $request->validate([
            'codigo_admin' => 'required|string',
            'observacion_seguridad' => 'required|string|min:8|max:255',
        ]);

        if (! AdminCodeGuard::validate($validated['codigo_admin'])) {
            return back()->with('error', AdminCodeGuard::errorMessage());
        }

        $revoked = MobileTokenManager::revokeUserTokens(
            $user,
            $request->user(),
            $validated['observacion_seguridad']
        );

        AuditLogger::log(
            'users.mobile_tokens.revoked',
            $user,
            [
                'target_user_id' => $user->id,
                'target_user_email' => $user->email,
                'observacion_seguridad' => $validated['observacion_seguridad'],
                'revoked_tokens' => $revoked,
            ],
            'Revoco sesiones moviles del usuario desde gestion de usuarios.'
        );

        AccessLogger::record(
            'mobile.tokens.revoked-by-admin',
            [
                'email' => $user->email,
                'status' => $revoked > 0 ? 'warning' : 'info',
                'reason' => $validated['observacion_seguridad'],
                'revoked_tokens' => $revoked,
            ],
            $user,
            $request->user()
        );

        if ($revoked === 0) {
            return back()->with('success', 'El usuario no tenia sesiones moviles activas.');
        }

        return back()->with('success', 'Se revocaron ' . $revoked . ' sesiones moviles de ' . $user->name . '.');
    }

    public function esSuperAdmin($id)
    {
        if (! $this->userCanAny(['users.view', 'users.edit'])) {
            abort(403);
        }

        $user = User::with('roles')->findOrFail($id);

        return response()->json([
            'es_super_admin' => $user->hasRole('super-admin'),
        ]);
    }

    protected function rolesDisponibles()
    {
        return $this->rolesAsignables();
    }

    protected function allowedRoleNames(): array
    {
        return $this->rolesDisponibles()->pluck('name')->values()->all();
    }

    protected function sucursalesDisponibles(?int $actual = null)
    {
        // La sucursal que ya tiene el usuario sigue en la lista aunque esté desactivada
        return Sucursal::query()
            ->where('active', true)
            ->when($actual, fn ($query) => $query->orWhere('id', $actual))
            ->orderBy('name')
            ->get();
    }

    private function selectedRoles(Request $request): array
    {
        return array_values(array_unique(array_filter(array_merge(
            [$request->input('role')],
            array_diff($request->input('extra_roles', []), [$request->input('role')])
        ))));
    }

    private function suggestUsernameFromName(string $fullName): string
    {
        $parts = preg_split('/\s+/', trim($fullName)) ?: [];
        $firstName = $parts[0] ?? '';
        $lastName = $parts[1] ?? '';

        $base = $this->normalizeUsernamePart($firstName . $lastName);

        if ($base === '') {
            $base = 'usuario';
        }

        $candidate = $base;
        $suffix = 2;

        while (User::where('username', $candidate)->exists()) {
            $candidate = $base . $suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function normalizeUsernamePart(string $value): string
    {
        $normalized = Str::lower(Str::ascii(trim($value)));
        $normalized = preg_replace('/[^a-z0-9]+/', '', $normalized);

        return $normalized ?: '';
    }

    private function roleAssignmentError(array $selectedRoles, ?User $target = null): ?string
    {
        $actor = auth()->user();

        if (in_array('super-admin', $selectedRoles, true) && ! $actor->hasRole('super-admin')) {
            return 'Solo un super-admin puede asignar ese rol.';
        }

        if (in_array('admin', $selectedRoles, true) && ! $actor->hasAnyRole(['admin', 'super-admin'])) {
            return 'Solo un administrador puede asignar el rol admin.';
        }

        $yaTiene = $target ? $target->getAllPermissions()->pluck('name')->all() : [];

        if ($this->permisosNoOtorgables($this->permisosDeRoles($selectedRoles), $yaTiene) !== []) {
            return 'Ese rol da permisos que tu cuenta no tiene, así que no puedes asignarlo.';
        }

        return null;
    }

    private function actorCanManageSecurity(): bool
    {
        $actor = auth()->user();

        return $actor?->hasAnyRole(self::SECURITY_ADMIN_ROLES) ?? false;
    }

    private function assignTemporaryPassword(User $user, string $temporaryPassword): void
    {
        $user->forceFill([
            'password' => Hash::make($temporaryPassword),
            'force_password_change' => true,
            'password_changed_at' => null,
            'temporary_password_assigned_at' => now('America/Lima'),
            'failed_login_attempts' => 0,
            'locked_at' => null,
        ])->save();

        MobileTokenManager::revokeUserTokens(
            $user,
            auth()->user(),
            'Se reasigno una clave temporal y se cerraron sesiones moviles activas.'
        );
    }

    private function generateTemporaryPassword(): string
    {
        return 'Cine' . random_int(1000, 9999) . Str::upper(Str::random(3));
    }

    private function buildWhatsAppCredentialMessage(string $template, User $user, string $temporaryPassword): string
    {
        $issuedAt = now('America/Lima')->format('d/m/Y H:i');

        return trim(strtr($template, [
            '[Nombre]' => $user->name,
            '[Usuario]' => $user->username ?: $user->email,
            '[Correo]' => $user->email,
            '[Contrasena]' => $temporaryPassword,
            '[Contraseña]' => $temporaryPassword,
            '[Password]' => $temporaryPassword,
            '[Fecha]' => $issuedAt,
            '[LoginURL]' => route('login'),
            '[App]' => config('app.name'),
        ]));
    }

    private function mailConfigurationError(): ?string
    {
        return MailConfigurationGuard::errorMessage();
    }
}
