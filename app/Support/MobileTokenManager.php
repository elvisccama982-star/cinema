<?php

namespace App\Support;

use App\Models\MobileApiToken;
use App\Models\User;
use Illuminate\Support\Str;

class MobileTokenManager
{
    public static function issue(User $user, array $context = []): array
    {
        $deviceId = filled($context['device_id'] ?? null) ? (string) $context['device_id'] : null;
        $deviceName = trim((string) ($context['device_name'] ?? 'App movil'));
        $platform = trim((string) ($context['platform'] ?? 'android'));
        $abilities = $context['abilities'] ?? ['mobile'];
        $expiresAt = now('America/Lima')->addDays((int) config('mobile_auth.token_ttl_days', 30));
        $actor = $context['actor'] ?? $user;

        if ($deviceId) {
            static::revokeUserTokens(
                $user,
                $actor,
                'Nueva sesion iniciada desde el mismo dispositivo.',
                null,
                $deviceId
            );
        }

        $plainTextToken = 'cm_' . Str::random(60);

        $token = MobileApiToken::create([
            'user_id' => $user->id,
            'name' => $deviceName !== '' ? $deviceName : 'App movil',
            'token_hash' => hash('sha256', $plainTextToken),
            'token_prefix' => substr($plainTextToken, 0, 12),
            'device_id' => $deviceId,
            'platform' => $platform !== '' ? $platform : 'android',
            'abilities' => is_array($abilities) && $abilities !== [] ? array_values($abilities) : ['mobile'],
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'last_used_at' => now('America/Lima'),
            'expires_at' => $expiresAt,
        ]);

        return [$plainTextToken, $token];
    }

    public static function findActiveToken(?string $plainTextToken): ?MobileApiToken
    {
        if (! filled($plainTextToken)) {
            return null;
        }

        return MobileApiToken::query()
            ->with('user.roles', 'user.permissions')
            ->active()
            ->where('token_hash', hash('sha256', (string) $plainTextToken))
            ->first();
    }

    public static function touch(MobileApiToken $token): void
    {
        $token->forceFill([
            'last_used_at' => now('America/Lima'),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ])->save();
    }

    public static function revoke(MobileApiToken $token, ?User $actor = null, ?string $reason = null): void
    {
        if ($token->revoked_at) {
            return;
        }

        $token->forceFill([
            'revoked_at' => now('America/Lima'),
            'revoked_reason' => $reason,
            'revoked_by_user_id' => $actor?->id,
        ])->save();
    }

    public static function revokeUserTokens(
        User $user,
        ?User $actor = null,
        ?string $reason = null,
        ?int $exceptTokenId = null,
        ?string $onlyDeviceId = null
    ): int {
        $query = $user->mobileTokens()->active();

        if ($exceptTokenId) {
            $query->whereKeyNot($exceptTokenId);
        }

        if ($onlyDeviceId) {
            $query->where('device_id', $onlyDeviceId);
        }

        $tokens = $query->get();

        foreach ($tokens as $token) {
            static::revoke($token, $actor, $reason);
        }

        return $tokens->count();
    }
}
