<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\YapeRecibido;
use App\Support\NotificacionYape;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** La app envía aquí cada notificación de Yape que llega al celular. */
class YapeApiController extends Controller
{
    public function registrar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'texto' => ['required', 'string', 'max:1000'],
            'recibido_ms' => ['required', 'integer', 'min:0'],
            'equipo' => ['nullable', 'string', 'max:80'],
        ]);

        $leido = NotificacionYape::leer($datos['texto']);
        if (! $leido) {
            // 422: la app no la reintenta, no es un pago que se pueda leer
            return response()->json(['success' => false, 'message' => 'La notificación no es un pago recibido de Yape.'], 422);
        }

        $ahora = now('America/Lima');
        $recibido = Carbon::createFromTimestampMs((int) $datos['recibido_ms'])->timezone('America/Lima');
        // Un reloj del celular adelantado no debe dejar pagos "en el futuro"
        if ($recibido->greaterThan($ahora->copy()->addMinutes(5))) {
            $recibido = $ahora;
        }

        $texto = mb_substr(trim(preg_replace('/\s+/u', ' ', $datos['texto'])), 0, 500);
        $huella = hash('sha256', mb_strtolower($texto) . '|' . $recibido->format('Y-m-d H:i'));

        $yape = YapeRecibido::firstOrCreate(['huella' => $huella], [
            'monto' => $leido['monto'],
            'remitente' => $leido['remitente'],
            'codigo_seguridad' => $leido['codigo'],
            'texto' => $texto,
            'recibido_en' => $recibido->toDateTimeString(),
            'user_id' => auth()->id(),
            'equipo' => $datos['equipo'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'nuevo' => $yape->wasRecentlyCreated,
            'message' => $yape->wasRecentlyCreated ? 'Yape registrado.' : 'Este Yape ya estaba registrado.',
            'data' => $this->fila($yape),
        ], $yape->wasRecentlyCreated ? 201 : 200);
    }

    public function lista(Request $request): JsonResponse
    {
        $fecha = rescue(fn () => Carbon::parse($request->query('fecha'), 'America/Lima'), now('America/Lima'), false) ?? now('America/Lima');
        $base = YapeRecibido::whereDate('recibido_en', $fecha->toDateString());

        return response()->json(['success' => true, 'data' => [
            'fecha' => $fecha->toDateString(),
            'total' => round((float) (clone $base)->sum('monto'), 2),
            'cantidad' => (clone $base)->count(),
            'yapes' => (clone $base)->latest('recibido_en')->limit(200)->get()->map(fn ($y) => $this->fila($y))->values(),
        ]]);
    }

    /** La app espera aquí el Yape del monto que está cobrando. */
    public function esperar(Request $request): JsonResponse
    {
        $monto = (float) $request->query('monto', 0);
        $yape = $monto > 0 ? YapeRecibido::paraCobro($monto) : null;

        return response()->json(['success' => true, 'data' => $yape?->datosEspera()]);
    }

    private function fila(YapeRecibido $yape): array
    {
        return [
            'id' => $yape->id,
            'monto' => (float) $yape->monto,
            'remitente' => $yape->remitente,
            'codigo_seguridad' => $yape->codigo_seguridad,
            'recibido_en' => $yape->recibido_en?->toIso8601String(),
            'revisado' => $yape->revisado_en !== null,
        ];
    }
}
