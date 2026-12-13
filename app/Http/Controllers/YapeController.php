<?php

namespace App\Http\Controllers;

use App\Models\YapeRecibido;
use App\Support\ExcelConDiseno;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Yapes que llegaron al celular de caja, para revisar y cuadrar la caja. */
class YapeController extends Controller
{
    public const ESTADOS = ['todos', 'sin_enlazar', 'enlazados'];

    public function index(Request $request)
    {
        $this->requireAnyPermission(['cash.view']);

        [$fecha, $hoy, $estado, $buscar] = $this->filtros($request);
        $delDia = YapeRecibido::whereDate('recibido_en', $fecha->toDateString());
        $ultimo = (clone $delDia)->latest('recibido_en')->value('recibido_en');

        return view('yapes.index', [
            'fecha' => $fecha,
            'hoy' => $hoy,
            'estado' => $estado,
            'buscar' => $buscar,
            'total' => (float) (clone $delDia)->sum('monto'),
            'cantidad' => (clone $delDia)->count(),
            'sinEnlazar' => (clone $delDia)->whereNull('enlazado_en')->count(),
            'montoSinEnlazar' => (float) (clone $delDia)->whereNull('enlazado_en')->sum('monto'),
            'ultimo' => $ultimo ? Carbon::parse($ultimo, 'America/Lima') : null,
            'sinRevisar' => YapeRecibido::sinRevisar()->count(),
            'yapes' => $this->consulta($fecha, $estado, $buscar)
                ->with(['usuario:id,name', 'enlazador:id,name'])
                ->paginate(50)
                ->withQueryString(),
        ]);
    }

    /** Los Yapes del día (con el filtro y la búsqueda de la pantalla) en Excel. */
    public function exportar(Request $request)
    {
        $this->requireAnyPermission(['cash.view']);

        [$fecha, , $estado, $buscar] = $this->filtros($request);

        $filas = $this->consulta($fecha, $estado, $buscar)
            ->with(['usuario:id,name', 'enlazador:id,name'])
            ->reorder('recibido_en')
            ->get()
            ->map(fn (YapeRecibido $y) => [
                'Hora' => $y->recibido_en,
                'Quién yapeó' => $y->nombre(),
                'Cód. seguridad' => $y->codigo_seguridad ?? '',
                'Monto' => (float) $y->monto,
                'Cobro' => $y->alquiler_id ? 'Servicio #' . $y->alquiler_id : ($y->venta_id ? 'Venta #' . $y->venta_id : 'Sin enlazar'),
                'Cobrado por' => $y->enlazador?->name ?? '',
                'Celular' => trim(($y->usuario?->name ?? '') . ($y->equipo ? ' · ' . $y->equipo : '')),
                'Notificación' => $y->texto,
            ]);

        $subtitulo = $fecha->format('d/m/Y')
            . ($estado === 'sin_enlazar' ? ' · Sin enlazar' : ($estado === 'enlazados' ? ' · Enlazados a un cobro' : ''))
            . ($buscar !== '' ? ' · Búsqueda: ' . $buscar : '');

        return ExcelConDiseno::desdeFilas('Yapes recibidos', $subtitulo, $filas, [
            'Hora' => 'hora',
            'Monto' => 'soles',
        ])->descargar('yapes_' . $fecha->format('Ymd') . '.xlsx');
    }

    /** @return array{0: Carbon, 1: Carbon, 2: string, 3: string} */
    private function filtros(Request $request): array
    {
        $hoy = now('America/Lima');
        $fecha = rescue(fn () => Carbon::parse($request->query('fecha'), 'America/Lima'), $hoy, false) ?? $hoy;
        if ($fecha->greaterThan($hoy)) {
            $fecha = $hoy;
        }
        $estado = in_array($request->query('estado'), self::ESTADOS, true) ? $request->query('estado') : 'todos';
        $buscar = mb_substr(trim((string) $request->query('q', '')), 0, 60);

        return [$fecha, $hoy, $estado, $buscar];
    }

    /** Por nombre, código de seguridad, monto (15 o S/ 15.00) o número de servicio/venta (#25). */
    private function consulta(Carbon $fecha, string $estado, string $buscar)
    {
        return YapeRecibido::whereDate('recibido_en', $fecha->toDateString())
            ->when($estado === 'sin_enlazar', fn ($q) => $q->whereNull('enlazado_en'))
            ->when($estado === 'enlazados', fn ($q) => $q->whereNotNull('enlazado_en'))
            ->when($buscar !== '', function ($q) use ($buscar) {
                $like = '%' . addcslashes($buscar, '%_\\') . '%';
                $numero = ltrim(str_ireplace(['S/', ',', ' '], '', $buscar), '#');
                $q->where(function ($q) use ($like, $numero) {
                    $q->where('remitente', 'like', $like)->orWhere('codigo_seguridad', 'like', $like);
                    if (is_numeric($numero)) {
                        $q->orWhere('monto', round((float) $numero, 2));
                        if (ctype_digit($numero)) {
                            $q->orWhere('alquiler_id', (int) $numero)->orWhere('venta_id', (int) $numero);
                        }
                    }
                });
            })
            ->latest('recibido_en')
            ->latest('id');
    }

    /**
     * Yapes llegados después de [despues] para el aviso emergente de la web.
     * Sin [despues] solo devuelve el último id, para empezar a escuchar desde ahí.
     */
    public function nuevos(Request $request)
    {
        if (! $this->userCan('cash.view')) {
            return response()->json(['ultimo_id' => 0, 'yapes' => []], 403);
        }

        $ultimoId = (int) YapeRecibido::max('id');
        $despues = $request->query('despues');
        if ($despues === null || ! ctype_digit((string) $despues)) {
            return response()->json(['ultimo_id' => $ultimoId, 'yapes' => []]);
        }

        // Tras mucho tiempo fuera no se muestra una ráfaga de avisos viejos: solo los de la última media hora
        $yapes = YapeRecibido::where('id', '>', (int) $despues)
            ->where('recibido_en', '>=', now('America/Lima')->subMinutes(30)->toDateTimeString())
            ->orderBy('id')
            ->limit(5)
            ->get()
            ->map(fn (YapeRecibido $y) => [
                'id' => $y->id,
                'monto' => 'S/ ' . number_format((float) $y->monto, 2),
                'remitente' => $y->nombre(),
                'codigo' => $y->codigo_seguridad,
                'hora' => $y->recibido_en->format('h:i A'),
            ]);

        return response()->json(['ultimo_id' => $ultimoId, 'yapes' => $yapes]);
    }

    /** Mientras el cajero espera un pago: devuelve el Yape de ese monto apenas llegue. */
    public function esperar(Request $request)
    {
        if (! $this->userCanAny(['services.charge', 'sales.charge'])) {
            return response()->json(['yape' => null], 403);
        }

        $monto = (float) $request->query('monto', 0);
        $yape = $monto > 0 ? YapeRecibido::paraCobro($monto) : null;

        return response()->json(['yape' => $yape?->datosEspera()]);
    }

    /** Marca como vistos todos los Yapes pendientes: dejan de salir en la campana. */
    public function revisar()
    {
        $this->requireAnyPermission(['cash.view']);

        $cantidad = YapeRecibido::sinRevisar()->update([
            'revisado_en' => now('America/Lima'),
            'revisado_por' => auth()->id(),
        ]);

        return back()->with('success', $cantidad === 1 ? '1 Yape marcado como revisado.' : $cantidad . ' Yapes marcados como revisados.');
    }
}
