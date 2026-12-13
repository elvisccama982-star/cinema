<?php

namespace App\Http\Controllers;

use App\Models\Alquiler;
use App\Models\Venta;
use App\Models\VentaDetalle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Support\ExcelConDiseno;

class ReporteController extends Controller
{
    public const METODOS = [
        'efectivo' => 'Efectivo',
        'yape' => 'Yape',
        'plin' => 'Plin',
        'tarjeta' => 'Tarjeta',
        'transferencia' => 'Transferencia',
        'cumple' => 'Cortesía',
    ];

    public function index(Request $request)
    {
        $this->requireAnyPermission(['reports.view']);

        return view('reporte.index', $this->datosIngresos($this->filtros($request)));
    }

    /** Totales, comparación, gráfico, métodos, productos y movimientos del rango; los usan la web y la app. */
    protected function datosIngresos(array $filtros): array
    {
        [$servicios, $ventas] = $this->datos($filtros);

        $totalServicios = (float) $servicios->sum('precio');
        $totalProductos = (float) $ventas->sum('total');
        $total = $totalServicios + $totalProductos;
        $operaciones = $servicios->count() + $ventas->count();

        // Mismo rango inmediatamente anterior, para comparar
        // Días calendario completos (diffInDays da decimales: hoy completo saldría 1.99)
        $dias = (int) $filtros['desde']->copy()->startOfDay()->diffInDays($filtros['hasta']->copy()->startOfDay()) + 1;
        $anterior = $this->datos([
            'desde' => $filtros['desde']->copy()->subDays((int) $dias),
            'hasta' => $filtros['desde']->copy()->subSecond(),
            'metodo' => $filtros['metodo'],
        ]);
        $totalAnterior = (float) $anterior[0]->sum('precio') + (float) $anterior[1]->sum('total');

        // Ingresos por método de pago (servicios y productos juntos)
        $porMetodo = collect();
        foreach ($servicios as $s) {
            $porMetodo[$s->metodo_key] = ($porMetodo[$s->metodo_key] ?? 0) + (float) $s->precio;
        }
        foreach ($ventas as $v) {
            $porMetodo[$v->metodo_key] = ($porMetodo[$v->metodo_key] ?? 0) + (float) $v->total;
        }
        $porMetodo = $porMetodo->sortDesc();

        // Gráfico: por hora si es un solo día, por día en otro caso
        $porHora = $dias === 1;
        $serie = [];
        if ($porHora) {
            for ($h = 0; $h < 24; $h++) {
                $serie[sprintf('%02d', $h)] = ['servicios' => 0, 'productos' => 0];
            }
        } else {
            for ($d = $filtros['desde']->copy(); $d->lte($filtros['hasta']); $d->addDay()) {
                $serie[$d->format('Y-m-d')] = ['servicios' => 0, 'productos' => 0];
            }
        }
        $clave = fn ($fecha) => $porHora ? $fecha->format('H') : $fecha->format('Y-m-d');
        foreach ($servicios as $s) {
            $serie[$clave($s->created_at)]['servicios'] += (float) $s->precio;
        }
        foreach ($ventas as $v) {
            $serie[$clave($v->created_at)]['productos'] += (float) $v->total;
        }
        if ($porHora) {
            // Solo las horas con movimiento y las que quedan entre ellas
            $conDatos = array_keys(array_filter($serie, fn ($x) => $x['servicios'] + $x['productos'] > 0));
            $serie = $conDatos ? array_slice($serie, (int) min($conDatos), (int) max($conDatos) - (int) min($conDatos) + 1, true) : [];
        }
        $grafico = [
            'labels' => array_map(fn ($k) => $porHora ? $k . ':00' : Carbon::parse($k)->format('d/m'), array_keys($serie)),
            'servicios' => array_values(array_map(fn ($x) => round($x['servicios'], 2), $serie)),
            'productos' => array_values(array_map(fn ($x) => round($x['productos'], 2), $serie)),
        ];

        // Productos más vendidos del rango
        $topProductos = VentaDetalle::query()
            ->join('ventas', 'ventas.id', '=', 'venta_detalle.venta_id')
            ->leftJoin('productos', 'productos.id', '=', 'venta_detalle.producto_id')
            ->whereIn('ventas.id', $ventas->pluck('id'))
            ->groupBy('venta_detalle.producto_id', 'productos.nombre')
            ->selectRaw('venta_detalle.producto_id, productos.nombre, SUM(venta_detalle.cantidad) as unidades, SUM(venta_detalle.subtotal) as importe')
            ->orderByDesc('unidades')
            ->limit(5)
            ->toBase()
            ->get();

        // Movimientos del rango, más recientes primero
        $movimientos = $servicios->map(fn ($s) => [
            'tipo' => 'servicio',
            'fecha' => $s->created_at,
            'titulo' => $s->pelicula->titulo ?? 'Servicio',
            'detalle' => trim(self::sala($s) . ' · ' . ($s->cliente ?: 'Cliente')),
            'metodo' => $s->metodo_key,
            'monto' => (float) $s->precio,
            'descuento' => (float) $s->descuento_monto,
            'url' => route('alquileres.show', $s->id),
        ])->concat($ventas->map(fn ($v) => [
            'tipo' => 'venta',
            'fecha' => $v->created_at,
            'titulo' => 'Venta #' . $v->id,
            'detalle' => $v->detalles->map(fn ($d) => $d->cantidad . '× ' . ($d->producto->nombre ?? 'Producto'))->implode(', '),
            'metodo' => $v->metodo_key,
            'monto' => (float) $v->total,
            'descuento' => (float) $v->descuento_monto,
            'url' => $v->alquiler_id ? route('alquileres.show', $v->alquiler_id) : null,
        ]))->sortByDesc('fecha')->values();

        return [
            'filtros' => $filtros,
            'metodos' => self::METODOS,
            'resumen' => [
                'total' => $total,
                'servicios' => $totalServicios,
                'productos' => $totalProductos,
                'operaciones' => $operaciones,
                'n_servicios' => $servicios->count(),
                'n_ventas' => $ventas->count(),
                'promedio' => $operaciones > 0 ? $total / $operaciones : 0,
                'descuentos' => (float) $servicios->sum('descuento_monto') + (float) $ventas->sum('descuento_monto'),
                'cortesias' => $servicios->where('metodo_key', 'cumple')->count(),
                'anterior' => $totalAnterior,
                'variacion' => $totalAnterior > 0 ? round(($total - $totalAnterior) / $totalAnterior * 100) : null,
                'dias' => (int) $dias,
            ],
            'porMetodo' => $porMetodo,
            'grafico' => $grafico,
            'porHora' => $porHora,
            'topProductos' => $topProductos,
            'movimientos' => $movimientos,
        ];
    }

    /**
     * Excel con todos los movimientos del rango (servicios y ventas).
     */
    public function exportExcel(Request $request)
    {
        $this->requireAnyPermission(['reports.view']);

        $filtros = $this->filtros($request);
        [$servicios, $ventas] = $this->datos($filtros);

        $filas = $servicios->map(fn ($s) => [
            'Fecha' => $s->created_at,
            'Tipo' => 'Servicio',
            'Detalle' => ($s->pelicula->titulo ?? 'Servicio') . ' · ' . self::sala($s),
            'Cliente' => $s->cliente ?: '',
            'Método' => self::METODOS[$s->metodo_key] ?? 'Sin registrar',
            'Descuento' => (float) $s->descuento_monto,
            'Monto' => (float) $s->precio,
        ])->concat($ventas->map(fn ($v) => [
            'Fecha' => $v->created_at,
            'Tipo' => 'Productos',
            'Detalle' => $v->detalles->map(fn ($d) => $d->cantidad . 'x ' . ($d->producto->nombre ?? 'Producto'))->implode(', '),
            'Cliente' => $v->alquiler->cliente ?? '',
            'Método' => self::METODOS[$v->metodo_key] ?? 'Sin registrar',
            'Descuento' => (float) $v->descuento_monto,
            'Monto' => (float) $v->total,
        ]))->sortBy('Fecha')->values();

        if ($filas->isEmpty()) {
            return redirect()->route('reporte.index', $request->query())
                ->with('error', 'No hay ingresos para exportar en ese rango.');
        }

        $nombre = 'reporte_' . $filtros['desde']->format('Ymd') . '_' . $filtros['hasta']->format('Ymd') . '.xlsx';

        return ExcelConDiseno::desdeFilas(
            'Reporte de ingresos',
            'Del ' . $filtros['desde']->format('d/m/Y') . ' al ' . $filtros['hasta']->format('d/m/Y'),
            $filas,
            ['Fecha' => 'fechahora', 'Descuento' => 'soles', 'Monto' => 'soles', 'Detalle' => ['ancho' => 50]]
        )->descargar($nombre);
    }

    private static function sala(Alquiler $s): string
    {
        $nombre = (string) ($s->sala->nombre ?? '');

        return $nombre === '' ? 'Sala' : (is_numeric($nombre) ? 'Sala ' . $nombre : $nombre);
    }

    /**
     * Rutas antiguas: se redirigen al reporte con los mismos filtros.
     */
    public function pagosPorMetodo(Request $request)
    {
        return redirect()->route('reporte.index', $request->query());
    }

    public function exportVentasExcel(Request $request)
    {
        return $this->exportExcel($this->rangoDesdeFecha($request));
    }

    public function exportAlquileresExcel(Request $request)
    {
        return $this->exportExcel($this->rangoDesdeFecha($request));
    }

    private function rangoDesdeFecha(Request $request): Request
    {
        $fecha = $request->input('fecha');

        return $request->duplicate(array_filter([
            'desde' => $fecha,
            'hasta' => $fecha,
            'metodo' => $request->input('metodo_pago'),
        ]));
    }

    /**
     * Rango válido (como máximo un año y sin pasar de hoy) y método de pago.
     */
    protected function filtros(Request $request): array
    {
        $hoy = now('America/Lima');
        $leer = function ($valor) {
            try {
                return $valor ? Carbon::parse($valor, 'America/Lima') : null;
            } catch (\Throwable $e) {
                return null;
            }
        };

        // Compatibilidad con el parámetro antiguo ?fecha=
        $desde = $leer($request->input('desde', $request->input('fecha'))) ?? $hoy->copy();
        $hasta = $leer($request->input('hasta', $request->input('fecha'))) ?? $hoy->copy();
        if ($hasta->lt($desde)) {
            [$desde, $hasta] = [$hasta, $desde];
        }
        // min()/max() devuelven una de las instancias: se copian para que desde y hasta no sean el mismo objeto.
        $hasta = $hasta->min($hoy)->copy();
        $desde = $desde->min($hasta)->max($hasta->copy()->subDays(365))->copy();

        $metodo = (string) $request->input('metodo', $request->input('metodo_pago', ''));

        return [
            'desde' => $desde->startOfDay(),
            'hasta' => $hasta->endOfDay(),
            'metodo' => array_key_exists($metodo, self::METODOS) || $metodo === 'sin_registrar' ? $metodo : '',
        ];
    }

    /**
     * Servicios cobrados y ventas pagadas del rango. El método de una venta sin
     * método propio es el del servicio al que pertenece.
     *
     * @return array{0: Collection, 1: Collection}
     */
    private function datos(array $filtros): array
    {
        $rango = [$filtros['desde']->toDateTimeString(), $filtros['hasta']->toDateTimeString()];

        $servicios = Alquiler::query()
            ->with(['pelicula:id,titulo', 'sala:id,nombre'])
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('cobros')->whereColumn('cobros.alquiler_id', 'alquileres.id'))
            ->whereBetween('created_at', $rango)
            ->get()
            ->each(fn ($s) => $s->metodo_key = $s->metodo_pago ?: 'sin_registrar');

        $ventas = Venta::query()
            ->with(['detalles.producto:id,nombre', 'alquiler:id,cliente,metodo_pago'])
            ->where('estado', 'pagado')
            ->whereBetween('created_at', $rango)
            ->get()
            ->each(fn ($v) => $v->metodo_key = $v->metodo_pago ?: ($v->alquiler->metodo_pago ?? 'sin_registrar'));

        if ($filtros['metodo'] !== '') {
            $servicios = $servicios->where('metodo_key', $filtros['metodo'])->values();
            $ventas = $ventas->where('metodo_key', $filtros['metodo'])->values();
        }

        return [$servicios, $ventas];
    }
}
