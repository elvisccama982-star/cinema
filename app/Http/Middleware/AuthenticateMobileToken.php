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

        if ($user->locked_at) {
            MobileTokenManager::revoke($token, $user, 'Cuenta bloqueada.');

            return response()->json([
                'success' => false,
                'message' => 'La cuenta esta bloqueada. Solicita desbloqueo al administrador.',
            ], 423);
        }

        MobileTokenManager::touch($token);

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);
        $request->attributes->set('mobile_token', $token);

        return $next($request);
    }
}
