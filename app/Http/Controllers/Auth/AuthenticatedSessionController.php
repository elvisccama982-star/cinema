<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AccessLogger;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    private const MAX_FAILED_ATTEMPTS = 3;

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

        if ($user->locked_at) {
            AccessLogger::record('login.blocked', [
                'email' => $user->email,
                'username' => $user->username,
                'status' => 'danger',
                'reason' => 'Cuenta bloqueada',
            ], $user);

            return back()->withErrors([
                'username' => 'Tu cuenta esta bloqueada. Solo un administrador puede desbloquearla.',
            ])->onlyInput('username');
        }

        if (Hash::check((string) $request->input('password'), $user->password)) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();

            $user->forceFill([
                'last_login_at' => now('America/Lima'),
                'failed_login_attempts' => 0,
                'locked_at' => null,
            ])->save();

            RateLimiter::clear($rateLimitKey);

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

        $attempts = (int) $user->failed_login_attempts + 1;
        $lockNow = $attempts >= self::MAX_FAILED_ATTEMPTS;

        $user->forceFill([
            'failed_login_attempts' => $attempts,
            'locked_at' => $lockNow ? now('America/Lima') : null,
        ])->save();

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
                'username' => 'Tu cuenta fue bloqueada por varios intentos fallidos. Solicita desbloqueo al administrador.',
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
            'username' => 'Las credenciales no son correctas. Intento ' . $attempts . ' de ' . self::MAX_FAILED_ATTEMPTS . '.',
        ])->onlyInput('username');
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
