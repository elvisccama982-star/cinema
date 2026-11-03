<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Los servicios, ventas e ingresos contienen datos de clientes y de caja: sin sesión solo
 * responden si PUBLIC_SALES_API=true. Las apps deben usar /api/mobile/*, que pide token.
 */
class EnsurePublicSalesApiEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('cinema.public_sales_api')) {
            return response()->json([
                'success' => false,
                'message' => 'Este endpoint requiere iniciar sesión. Usa /api/mobile con un token.',
            ], 401);
        }

        return $next($request);
    }
}
