<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\MobileApiToken;
use App\Models\User;
use App\Support\AccessLogger;
use App\Support\AuditLogger;
use App\Support\MobileTokenManager;
use App\Support\MobileUserPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class MobileAuthController extends Controller
{
    private const MAX_FAILED_ATTEMPTS = 3;

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login' => 'nullable|string|max:255|required_without_all:username,email',
            'username' => 'nullable|string|max:255|required_without_all:login,email',
            'email' => 'nullable|string|max:255|required_without_all:login,username',
            'password' => 'required|string',
            'device_name' => 'required|string|max:80',
            'device_id' => 'nullable|string|max:120',
            'platform' => 'nullable|string|max:40',
        ]);

        $login = trim((string) ($validated['login'] ?? $validated['username'] ?? $validated['email'] ?? ''));
        $normalizedLogin = strtolower($login);
        $rateLimitKey = 'mobile-login:' . $normalizedLogin . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($rateLimitKey, 8)) {
            return response()->json([
                'success' => false,
                'message' => 'Has superado el numero de intentos. Espera un minuto antes de volver a intentar.',
            ], 429);
        }

        $user = User::query()
            ->where('username', $normalizedLogin)
            ->orWhere('email', $normalizedLogin)
            ->first();

        if (! $user) {
            RateLimiter::hit($rateLimitKey, 60);

            AccessLogger::record('mobile.login.failed', [
                'email' => str_contains($normalizedLogin, '@') ? $normalizedLogin : null,
                'username' => $normalizedLogin,
                'status' => 'warning',
                'reason' => 'Usuario no encontrado',
                'device_name' => $validated['device_name'],
                'channel' => 'mobile',
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Las credenciales no son correctas.',
            ], 422);
        }

        if (! $user->activo) {
            AccessLogger::record('mobile.login.rejected', [
                'email' => $user->email,
                'username' => $user->username,
                'status' => 'danger',
                'reason' => 'Cuenta inactiva',
                'device_name' => $validated['device_name'],
                'channel' => 'mobile',
            ], $user, $user);

            return response()->json([
                'success' => false,
                'message' => 'Tu cuenta esta inactiva. Contacta al administrador.',
            ], 403);
        }

        if ($user->locked_at) {
            AccessLogger::record('mobile.login.blocked', [
                'email' => $user->email,
                'username' => $user->username,
                'status' => 'danger',
                'reason' => 'Cuenta bloqueada',
                'device_name' => $validated['device_name'],
                'channel' => 'mobile',
            ], $user, $user);

            return response()->json([
                'success' => false,
                'message' => 'Tu cuenta esta bloqueada. Solo un administrador puede desbloquearla.',
            ], 423);
        }

        if (! Hash::check($validated['password'], $user->password)) {
            return $this->handleFailedLogin($request, $user, $rateLimitKey, $validated['device_name']);
        }

        $user->forceFill([
            'last_login_at' => now('America/Lima'),
            'failed_login_attempts' => 0,
            'locked_at' => null,
        ])->save();

        RateLimiter::clear($rateLimitKey);

        [$plainTextToken, $token] = MobileTokenManager::issue($user, [
            'device_name' => $validated['device_name'],
            'device_id' => $validated['device_id'] ?? null,
            'platform' => $validated['platform'] ?? 'android',
            'actor' => $user,
        ]);

        AccessLogger::record('mobile.login.success', [
            'email' => $user->email,
            'username' => $user->username,
            'status' => 'success',
            'device_name' => $token->name,
            'platform' => $token->platform,
            'channel' => 'mobile',
        ], $user, $user);

        AuditLogger::log(
            'mobile-auth.login',
            $user,
            [
                'target_user_id' => $user->id,
                'device_name' => $token->name,
                'device_id' => $token->device_id,
                'platform' => $token->platform,
                'token_id' => $token->id,
            ],
            'Inicio sesion en la app movil.'
        );

        return response()->json([
            'success' => true,
            'message' => $user->force_password_change
                ? 'Inicio de sesion correcto. Debes cambiar tu clave temporal.'
                : 'Inicio de sesion correcto.',
            'token' => $plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->expires_at?->toIso8601String(),
            'user' => MobileUserPayload::build($user->loadMissing('roles', 'permissions'), $token),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var \App\Models\MobileApiToken|null $token */
        $token = $request->attributes->get('mobile_token');
        $user = $request->user()?->loadMissing('roles', 'permissions');

        return response()->json([
            'success' => true,
            'user' => MobileUserPayload::build($user, $token),
        ]);
    }

    public function tokens(Request $request): JsonResponse
    {
        $tokens = $request->user()
            ->mobileTokens()
            ->active()
            ->latest('last_used_at')
            ->get()
            ->map(fn (MobileApiToken $token) => $this->tokenPayload($token, $request));
            ;

        return response()->json([
            'success' => true,
            'tokens' => $tokens,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var \App\Models\MobileApiToken|null $token */
        $token = $request->attributes->get('mobile_token');
        $user = $request->user();

        if ($token) {
            MobileTokenManager::revoke($token, $user, 'Cierre de sesion desde app movil.');
        }

        AccessLogger::record('mobile.logout', [
            'email' => $user?->email,
            'status' => 'info',
            'channel' => 'mobile',
            'token_id' => $token?->id,
        ], $user, $user);

        AuditLogger::log(
            'mobile-auth.logout',
            $user,
            [
                'target_user_id' => $user?->id,
                'token_id' => $token?->id,
            ],
            'Cerro sesion en la app movil.'
        );

        return response()->json([
            'success' => true,
            'message' => 'Sesion movil cerrada correctamente.',
        ]);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $user = $request->user();

        $revoked = MobileTokenManager::revokeUserTokens(
            $user,
            $user,
            'Cierre de sesion global desde app movil.'
        );

        AccessLogger::record('mobile.logout_all', [
            'email' => $user?->email,
            'status' => 'warning',
            'channel' => 'mobile',
            'revoked_tokens' => $revoked,
        ], $user, $user);

        AuditLogger::log(
            'mobile-auth.logout-all',
            $user,
            [
                'target_user_id' => $user?->id,
                'revoked_tokens' => $revoked,
            ],
            'Revoco todas sus sesiones moviles.'
        );

        return response()->json([
            'success' => true,
            'message' => 'Se cerraron todas las sesiones moviles del usuario.',
            'revoked_tokens' => $revoked,
        ]);
    }

    public function revokeToken(Request $request, MobileApiToken $token): JsonResponse
    {
        $user = $request->user();

        if ((int) $token->user_id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes revocar una sesion que no te pertenece.',
            ], 403);
        }

        MobileTokenManager::revoke($token, $user, 'Sesion revocada manualmente desde la app.');

        AccessLogger::record('mobile.token.revoked', [
            'email' => $user->email,
            'status' => 'warning',
            'channel' => 'mobile',
            'token_id' => $token->id,
            'device_name' => $token->name,
        ], $user, $user);

        AuditLogger::log(
            'mobile-auth.token-revoked',
            $user,
            [
                'target_user_id' => $user->id,
                'token_id' => $token->id,
                'device_name' => $token->name,
            ],
            'Revoco una sesion movil especifica.'
        );

        return response()->json([
            'success' => true,
            'message' => 'Sesion movil revocada correctamente.',
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();
        /** @var \App\Models\MobileApiToken|null $currentToken */
        $currentToken = $request->attributes->get('mobile_token');

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'La clave actual no es correcta.',
            ], 422);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'force_password_change' => false,
            'password_changed_at' => now('America/Lima'),
            'temporary_password_assigned_at' => null,
            'failed_login_attempts' => 0,
            'locked_at' => null,
        ])->save();

        $revoked = MobileTokenManager::revokeUserTokens(
            $user,
            $user,
            'Cambio de clave desde app movil.',
            $currentToken?->id
        );

        AccessLogger::record('mobile.password.changed', [
            'email' => $user->email,
            'status' => 'success',
            'channel' => 'mobile',
            'revoked_tokens' => $revoked,
        ], $user, $user);

        AuditLogger::log(
            'mobile-auth.password-changed',
            $user,
            [
                'target_user_id' => $user->id,
                'revoked_other_tokens' => $revoked,
            ],
            'Cambio su clave desde la app movil.'
        );

        return response()->json([
            'success' => true,
            'message' => 'Clave actualizada correctamente.',
            'user' => MobileUserPayload::build($user->loadMissing('roles', 'permissions'), $currentToken),
        ]);
    }

    private function handleFailedLogin(Request $request, User $user, string $rateLimitKey, string $deviceName): JsonResponse
    {
        $attempts = (int) $user->failed_login_attempts + 1;
        $lockNow = $attempts >= self::MAX_FAILED_ATTEMPTS;

        $user->forceFill([
            'failed_login_attempts' => $attempts,
            'locked_at' => $lockNow ? now('America/Lima') : null,
        ])->save();

        RateLimiter::hit($rateLimitKey, 60);

        if ($lockNow) {
            AccessLogger::record('mobile.account.locked', [
                'email' => $user->email,
                'username' => $user->username,
                'status' => 'danger',
                'reason' => 'Intentos fallidos consecutivos en app movil',
                'failed_login_attempts' => $attempts,
                'device_name' => $deviceName,
                'channel' => 'mobile',
            ], $user, $user);

            AuditLogger::log(
                'mobile-auth.locked',
                $user,
                [
                    'target_user_id' => $user->id,
                    'failed_login_attempts' => $attempts,
                    'ip' => $request->ip(),
                    'device_name' => $deviceName,
                ],
                'La cuenta fue bloqueada por intentos fallidos desde la app movil.'
            );

            return response()->json([
                'success' => false,
                'message' => 'Tu cuenta fue bloqueada por varios intentos fallidos. Solicita desbloqueo al administrador.',
            ], 423);
        }

        AccessLogger::record('mobile.login.failed', [
            'email' => $user->email,
            'username' => $user->username,
            'status' => 'warning',
            'failed_login_attempts' => $attempts,
            'reason' => 'Clave incorrecta',
            'device_name' => $deviceName,
            'channel' => 'mobile',
        ], $user, $user);

        return response()->json([
            'success' => false,
            'message' => 'Las credenciales no son correctas. Intento ' . $attempts . ' de ' . self::MAX_FAILED_ATTEMPTS . '.',
        ], 422);
    }

    private function tokenPayload(MobileApiToken $token, Request $request): array
    {
        /** @var \App\Models\MobileApiToken|null $currentToken */
        $currentToken = $request->attributes->get('mobile_token');

        return [
            'id' => $token->id,
            'device_name' => $token->name,
            'device_id' => $token->device_id,
            'platform' => $token->platform,
            'ip_address' => $token->ip_address,
            'last_used_at' => $token->last_used_at?->toIso8601String(),
            'expires_at' => $token->expires_at?->toIso8601String(),
            'is_current' => $currentToken ? (int) $currentToken->id === (int) $token->id : false,
        ];
    }
}
