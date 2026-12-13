<?php

namespace App\Http\Middleware;

use App\Support\MobileTokenManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateMobileToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainTextToken = $request->bearerToken() ?: $request->header('X-Mobile-Token');
        $token = MobileTokenManager::findActiveToken($plainTextToken);

        if (! $token || ! $token->user) {
            return response()->json([
                'success' => false,
                'message' => 'Token movil invalido o expirado.',
            ], 401);
        }

        $user = $token->user;

        if (! $user->activo) {
            MobileTokenManager::revoke($token, $user, 'Cuenta inactiva.');

            return response()->json([
                'success' => false,
                'message' => 'La cuenta esta inactiva.',
            ], 403);
        }

        // Sin revocar: el bloqueo es temporal y puede haberlo causado un extraño
        if ($user->estaBloqueado()) {
            return response()->json([
                'success' => false,
                'message' => 'La cuenta está bloqueada temporalmente por muchos intentos fallidos.',
            ], 423);
        }

        if ($user->force_password_change && ! $request->routeIs('api.mobile.me', 'api.mobile.logout', 'api.mobile.logout-all', 'api.mobile.password.update')) {
            return response()->json([
                'success' => false,
                'password_change_required' => true,
                'message' => 'Debes cambiar tu clave temporal para continuar.',
            ], 403);
        }

        MobileTokenManager::touch($token);

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);
        $request->attributes->set('mobile_token', $token);

        return $next($request);
    }
}
