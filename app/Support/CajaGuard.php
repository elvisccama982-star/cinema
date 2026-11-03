<?php

namespace App\Support;

use App\Models\Caja;
use Illuminate\Http\Request;

class CajaGuard
{
    public static function cajaAbierta(?int $userId = null): ?Caja
    {
        $userId = $userId ?? auth()->id();

        if (! $userId) {
            return null;
        }

        return Caja::with('usuarioApertura')
            ->abiertaParaUsuario($userId)
            ->latest('fecha_apertura')
            ->first();
    }

    public static function bloquearSiNoEstaAbierta(Request $request, ?string $mensaje = null)
    {
        if (self::cajaAbierta()) {
            return null;
        }

        $mensaje = $mensaje ?: 'Debes aperturar caja antes de registrar servicios, ventas o cobros.';

        if ($request->expectsJson() || $request->wantsJson() || $request->ajax() || $request->isJson()) {
            return response()->json([
                'success' => false,
                'mensaje' => $mensaje,
                'error' => $mensaje,
            ], 423);
        }

        return redirect()
            ->route('caja.apertura')
            ->with('error', $mensaje);
    }
}
