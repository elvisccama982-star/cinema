<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\CajaController;
use App\Models\Caja;
use App\Support\AdminCodeGuard;
use App\Support\CajaGuard;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Caja para la app móvil: usa los mismos cálculos, reglas y auditoría que la web.
 */
class CajaApiController extends CajaController
{
    /** Caja abierta del usuario (con su resumen en vivo), billetes para el arqueo e historial. */
    public function estado(): JsonResponse
    {
        $abierta = CajaGuard::cajaAbierta();
        $historial = Caja::with(['usuarioApertura', 'usuarioCierre'])
            ->latest('fecha_apertura')
            ->take(15)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'abierta' => $abierta ? $this->formatear($abierta, $this->calcularResumenCaja($abierta)) : null,
                'puede_cerrar' => $abierta ? $this->puedeCerrarCaja($abierta) : false,
                'pide_codigo_admin' => (bool) auth()->user()?->hasRole('super-admin'),
                'denominaciones' => collect(self::DENOMINACIONES)
                    ->map(fn ($d, $clave) => ['clave' => $clave, 'nombre' => $d['label'], 'valor' => (float) $d['value']])
                    ->values(),
                'historial' => $historial->map(fn (Caja $caja) => $this->formatear($caja, $this->resolverResumenTicket($caja)))->values(),
            ],
        ]);
    }

    public function abrir(Request $request): JsonResponse
    {
        $esSuperAdmin = (bool) auth()->user()?->hasRole('super-admin');
        $request->validate([
            'monto_apertura' => 'required|numeric|min:0',
            'observacion_apertura' => 'nullable|string|max:1000',
            'codigo_admin' => $esSuperAdmin ? 'required|string' : 'nullable|string',
        ], [
            'monto_apertura.required' => 'Ingresa el monto inicial.',
            'codigo_admin.required' => 'Ingresa el código admin.',
        ]);

        if ($esSuperAdmin && ! AdminCodeGuard::validate($request->codigo_admin)) {
            return $this->error(AdminCodeGuard::errorMessage(), 422);
        }

        if (CajaGuard::cajaAbierta()) {
            return $this->error('Ya tienes una caja abierta. Primero debes cerrarla antes de iniciar otra.', 409);
        }

        $caja = $this->registrarApertura((float) $request->monto_apertura, $request->observacion_apertura);

        return response()->json([
            'success' => true,
            'message' => 'Caja aperturada correctamente.',
            'data' => $this->formatear($caja->load('usuarioApertura'), $this->calcularResumenCaja($caja)),
        ], 201);
    }

    public function cerrar(Request $request): JsonResponse
    {
        $request->validate([
            'observacion_cierre' => 'nullable|string|max:1000',
            'arqueo' => 'required|array',
        ] + $this->reglasArqueo(), [
            'arqueo.required' => 'Cuenta el efectivo antes de cerrar.',
        ]);

        $caja = CajaGuard::cajaAbierta();
        if (! $caja) {
            return $this->error('No tienes una caja abierta para cerrar.', 409);
        }
        if (! $this->puedeCerrarCaja($caja)) {
            return $this->error('Solo el usuario que aperturó esta caja puede hacer el cuadre y cierre.', 403);
        }

        $resumen = $this->calcularResumenCaja($caja);
        $arqueo = $this->construirArqueoDetalle($request->input('arqueo', []));
        $diferencia = (float) $arqueo['total'] - $resumen['saldo_esperado_efectivo'];

        // Igual que en la web: solo se cierra si el efectivo contado cuadra con lo esperado
        if (round($diferencia, 2) !== 0.0) {
            return response()->json([
                'success' => false,
                'message' => 'La caja no cuadra. Revisa el arqueo antes de cerrar.',
                'data' => [
                    'esperado' => round($resumen['saldo_esperado_efectivo'], 2),
                    'contado' => $arqueo['total'],
                    'diferencia' => round($diferencia, 2),
                ],
            ], 422);
        }

        $this->registrarCierre($caja, $resumen, $arqueo, $diferencia, $request->observacion_cierre);
        $caja->refresh()->load(['usuarioApertura', 'usuarioCierre']);

        return response()->json([
            'success' => true,
            'message' => 'Caja cerrada correctamente.',
            'data' => $this->formatear($caja, $this->resolverResumenTicket($caja)),
        ]);
    }

    public function mostrar(Caja $caja): JsonResponse
    {
        $caja->loadMissing(['usuarioApertura', 'usuarioCierre']);

        return response()->json(['success' => true, 'data' => $this->formatear($caja, $this->resolverResumenTicket($caja))]);
    }

    public function reporte(Request $request): JsonResponse
    {
        $request->validate(['fecha' => 'nullable|date_format:Y-m-d']);
        $fecha = Carbon::parse($request->input('fecha', now('America/Lima')->format('Y-m-d')), 'America/Lima');
        $reporte = $this->buildDailyCashReport($fecha->copy()->startOfDay(), $fecha->copy()->endOfDay());

        return response()->json([
            'success' => true,
            'data' => [
                'fecha' => $fecha->format('Y-m-d'),
                'resumen' => $reporte['summary'],
                'turnos' => collect($reporte['rows'])->map(fn ($fila) => collect($fila)
                    ->except(['apertura_at', 'cierre_at'])
                    ->put('apertura', $fila['apertura_at']?->toIso8601String())
                    ->put('cierre', $fila['cierre_at']?->toIso8601String())
                    ->all())->values(),
            ],
        ]);
    }

    private function formatear(Caja $caja, array $resumen): array
    {
        $fecha = fn ($valor) => $valor ? Carbon::parse($valor)->timezone('America/Lima')->toIso8601String() : null;

        return [
            'id' => $caja->id,
            'ticket' => $resumen['ticket_codigo'] ?? null,
            'estado' => $caja->estado,
            'responsable' => $caja->usuarioApertura->name ?? null,
            'cerrada_por' => $caja->usuarioCierre->name ?? null,
            'apertura' => $fecha($caja->fecha_apertura),
            'cierre' => $fecha($caja->fecha_cierre),
            'duracion' => $resumen['duracion_humana'] ?? null,
            'monto_apertura' => (float) $caja->monto_apertura,
            'observacion_apertura' => $caja->observacion_apertura,
            'observacion_cierre' => $caja->observacion_cierre,
            'cobros' => $resumen['cobros'] ?? null,
            'ventas' => $resumen['ventas'] ?? null,
            'total_cobros' => (float) ($resumen['total_cobros'] ?? 0),
            'total_ventas' => (float) ($resumen['total_ventas'] ?? 0),
            'total_ingresos' => (float) ($resumen['total_ingresos'] ?? 0),
            'efectivo' => (float) ($resumen['ingresos_efectivo'] ?? 0),
            'yape' => (float) ($resumen['ingresos_yape'] ?? 0),
            'otros' => (float) (($resumen['ingresos_otros'] ?? 0) + ($resumen['ingresos_sin_metodo'] ?? 0)),
            'esperado_efectivo' => (float) ($resumen['saldo_esperado_efectivo'] ?? 0),
            'monto_contado' => isset($resumen['monto_contado']) ? (float) $resumen['monto_contado'] : null,
            'diferencia' => isset($resumen['diferencia']) ? (float) $resumen['diferencia'] : null,
            'arqueo' => collect($resumen['arqueo']['items'] ?? [])
                ->map(fn ($item, $clave) => ['clave' => $clave, 'nombre' => $item['label'], 'monto' => (float) $item['amount']])
                ->filter(fn ($item) => $item['monto'] > 0)
                ->values(),
        ];
    }

    private function error(string $mensaje, int $estado): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $mensaje], $estado);
    }
}
