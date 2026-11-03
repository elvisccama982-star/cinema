<?php

namespace App\Http\Middleware;

use App\Support\AccessLogger;
use App\Support\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->activo || $request->routeIs('logout')) {
            return $next($request);
        }

        $message = 'Fuiste desconectado porque tu cuenta fue inactivada por un administrador.';

        AccessLogger::record('session.revoked.inactive', [
            'email' => $user->email,
            'username' => $user->username,
            'status' => 'danger',
            'reason' => 'Cuenta inactivada durante la sesion',
            'session_id' => $request->session()->getId(),
        ], $user);

        AuditLogger::log(
            'auth.session_revoked.inactive',
            $user,
            [
                'email' => $user->email,
                'ip' => $request->ip(),
            ],
            'Cerro sesion automaticamente por cuenta inactiva.'
        );

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'redirect' => route('login'),
            ], 401);
        }

        return redirect()
            ->route('login')
            ->with('warning', $message);
    }
}
