<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AccessLogger;
use App\Support\AuditLogger;
use App\Support\BloqueoIngreso;
use App\Support\VerificacionDosPasos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    private const MINUTOS_PARA_VERIFICAR = 10;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:255',
            'password' => 'required|string',
        ]);

        $login = trim((string) $request->input('username'));
        $normalizedLogin = strtolower($login);
        $rateLimitKey = 'login:' . $normalizedLogin . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($rateLimitKey, 8)) {
            return back()->withErrors([
                'username' => 'Has superado el numero de intentos. Espera un minuto antes de volver a intentar.',
            ])->onlyInput('username');
        }

        $user = User::query()
            ->where('username', $normalizedLogin)
            ->orWhere('email', $normalizedLogin)
            ->first();

        if (! $user) {
            RateLimiter::hit($rateLimitKey, 60);

            AccessLogger::record('login.failed', [
                'email' => str_contains($normalizedLogin, '@') ? $normalizedLogin : null,
                'username' => $normalizedLogin,
                'status' => 'warning',
                'reason' => 'Usuario no encontrado',
            ]);

            return back()->withErrors([
                'username' => 'Las credenciales no son correctas.',
            ])->onlyInput('username');
        }

        if (! $user->activo) {
            AccessLogger::record('login.rejected', [
                'email' => $user->email,
                'username' => $user->username,
                'status' => 'danger',
                'reason' => 'Cuenta inactiva',
            ], $user);

            return back()->withErrors([
                'username' => 'Tu cuenta esta inactiva. Contacta al administrador.',
            ])->onlyInput('username');
        }

        if ($user->estaBloqueado()) {
            AccessLogger::record('login.blocked', [
                'email' => $user->email,
                'username' => $user->username,
                'status' => 'danger',
                'reason' => 'Cuenta bloqueada',
            ], $user);

            return back()->withErrors([
                'username' => 'Tu cuenta está bloqueada por muchos intentos fallidos. Espera ' . BloqueoIngreso::MINUTOS_CUENTA . ' minutos o pide a un administrador que la desbloquee.',
            ])->onlyInput('username');
        }

        if (BloqueoIngreso::conexionBloqueada($user)) {
            return back()->withErrors(['username' => BloqueoIngreso::mensajeConexion($user)])->onlyInput('username');
        }

        if (Hash::check((string) $request->input('password'), $user->password)) {
            RateLimiter::clear($rateLimitKey);
            BloqueoIngreso::limpiarConexion($user);

            // Con Google Authenticator la clave sola no abre sesión: falta el código
            if ($user->tieneDosPasos()) {
                $request->session()->regenerate();
                $request->session()->put('dos_pasos.pendiente', [
                    'user_id' => $user->id,
                    'expira' => now()->addMinutes(self::MINUTOS_PARA_VERIFICAR)->getTimestamp(),
                ]);

                return redirect()->route('login.dos-pasos');
            }

            return $this->completarIngreso($request, $user);
        }

        $lockNow = BloqueoIngreso::registrarFallo($user);
        $attempts = (int) $user->failed_login_attempts;

        RateLimiter::hit($rateLimitKey, 60);

        if ($lockNow) {
            AccessLogger::record('account.locked', [
                'email' => $user->email,
                'username' => $user->username,
                'status' => 'danger',
                'reason' => 'Intentos fallidos consecutivos',
                'failed_login_attempts' => $attempts,
            ], $user);

            AuditLogger::log(
                'auth.locked',
                $user,
                [
                    'email' => $user->email,
                    'username' => $user->username,
                    'ip' => $request->ip(),
                    'failed_login_attempts' => $attempts,
                ],
                'La cuenta fue bloqueada por intentos fallidos.'
            );

            return back()->withErrors([
                'username' => 'Tu cuenta quedó bloqueada ' . BloqueoIngreso::MINUTOS_CUENTA . ' minutos por muchos intentos fallidos.',
            ])->onlyInput('username');
        }

        AccessLogger::record('login.failed', [
            'email' => $user->email,
            'username' => $user->username,
            'status' => 'warning',
            'failed_login_attempts' => $attempts,
            'reason' => 'Clave incorrecta',
        ], $user);

        return back()->withErrors([
            'username' => 'Las credenciales no son correctas.',
        ])->onlyInput('username');
    }

    public function mostrarDosPasos(Request $request)
    {
        return $this->usuarioPendiente($request)
            ? view('auth.dos-pasos')
            : redirect()->route('login');
    }

    public function verificarDosPasos(Request $request)
    {
        $user = $this->usuarioPendiente($request);

        if (! $user) {
            $request->session()->forget('dos_pasos.pendiente');

            return redirect()->route('login')->withErrors(['username' => 'La verificación venció. Vuelve a ingresar tu clave.']);
        }

        $request->validate(['codigo' => 'required|string|max:20'], ['codigo.required' => 'Escribe el código de verificación.']);

        if (VerificacionDosPasos::bloqueado($user)) {
            $request->session()->forget('dos_pasos.pendiente');

            return redirect()->route('login')->withErrors([
                'username' => 'Demasiados códigos incorrectos. Espera ' . VerificacionDosPasos::minutosDeEspera($user) . ' minutos antes de volver a intentar.',
            ]);
        }

        $metodo = VerificacionDosPasos::comprobar($user, (string) $request->input('codigo'));

        if (! $metodo) {
            AccessLogger::record('login.two_factor.failed', [
                'email' => $user->email,
                'username' => $user->username,
                'status' => 'warning',
                'reason' => 'Código de verificación incorrecto',
            ], $user);

            return back()->withErrors(['codigo' => 'El código no es correcto o ya se usó. Espera el siguiente e inténtalo otra vez.']);
        }

        $request->session()->forget('dos_pasos.pendiente');

        $respuesta = $this->completarIngreso($request, $user);

        if ($metodo === 'recuperacion' && ! $user->force_password_change) {
            $restantes = count($user->two_factor_recovery_codes ?? []);

            return redirect()->route('profile.edit')->with('error', 'Entraste con un código de recuperación. Te quedan ' . $restantes . '. Si perdiste tu celular, desactiva y vuelve a activar Google Authenticator.');
        }

        return $respuesta;
    }

    private function usuarioPendiente(Request $request): ?User
    {
        $pendiente = $request->session()->get('dos_pasos.pendiente');

        if (! $pendiente || ($pendiente['expira'] ?? 0) < now()->getTimestamp()) {
            return null;
        }

        $user = User::find($pendiente['user_id'] ?? null);

        return $user && $user->activo && ! $user->estaBloqueado() && $user->tieneDosPasos() ? $user : null;
    }

    private function completarIngreso(Request $request, User $user)
    {
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now('America/Lima'),
            'failed_login_attempts' => 0,
            'locked_at' => null,
        ])->save();

        AccessLogger::record('login.success', [
            'email' => $user->email,
            'username' => $user->username,
            'status' => 'success',
            'session_id' => $request->session()->getId(),
        ], $user);

        AuditLogger::log(
            'auth.login',
            $user,
            [
                'email' => $user->email,
                'username' => $user->username,
                'ip' => $request->ip(),
            ],
            'Inicio sesion en el sistema.'
        );

        if ($user->force_password_change) {
            return redirect()
                ->route('security.force-password.edit')
                ->with('warning', 'Debes cambiar tu clave temporal antes de continuar.');
        }

        return redirect()->route('dashboard');
    }

    public function destroy(Request $request)
    {
        $user = $request->user();

        if ($user) {
            AccessLogger::record('logout', [
                'email' => $user->email,
                'status' => 'info',
                'session_id' => $request->session()->getId(),
            ], $user);

            AuditLogger::log(
                'auth.logout',
                $user,
                [
                    'email' => $user->email,
                    'ip' => $request->ip(),
                ],
                'Cerro sesion en el sistema.'
            );
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
