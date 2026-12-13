<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddSecurityHeaders
{
    private const CDN_SCRIPTS = 'https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://stackpath.bootstrapcdn.com https://cdn.datatables.net https://code.jquery.com https://ajax.googleapis.com https://use.fontawesome.com https://kit.fontawesome.com https://cdn.rawgit.com';

    private const FUENTES = 'https://fonts.gstatic.com https://fonts.bunny.net https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://stackpath.bootstrapcdn.com https://use.fontawesome.com https://ka-f.fontawesome.com';

    /** 'unsafe-inline' sigue porque las pantallas usan scripts y onclick en la misma página. */
    private static function politica(): string
    {
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' " . self::CDN_SCRIPTS,
            "style-src 'self' 'unsafe-inline' " . self::CDN_SCRIPTS . ' https://fonts.googleapis.com https://fonts.bunny.net',
            "font-src 'self' data: " . self::FUENTES,
            "img-src 'self' data: blob: https:",
            "connect-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://cdn.datatables.net https://ka-f.fontawesome.com",
            "frame-src 'self' blob:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Content-Security-Policy', self::politica());

        // Solo en el sitio publicado con HTTPS: en esta PC dejaría al navegador exigiendo HTTPS en 127.0.0.1
        if ($request->isSecure() && app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
