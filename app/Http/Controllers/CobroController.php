<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Cobro;
use App\Models\Alquiler;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\PdfBranding;
use App\Support\RangoFechas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Support\ExcelConDiseno;

class CobroController extends Controller
{
    // Lo que realmente entró a caja: lo pagado menos el vuelto (igual que en el cierre de caja)
    protected const NETO = 'CASE WHEN cobros.monto > COALESCE(cobros.vuelto, 0) THEN cobros.monto - COALESCE(cobros.vuelto, 0) ELSE 0 END';

    protected const METODOS = [
        'efectivo' => ['Efectivo', ['efectivo', 'cash']],
        'yape' => ['Yape / Plin', ['yape', 'plin', 'yape/plin', 'yape / plin']],
        'cumple' => ['Cortesía', ['cumple']],
    ];

    /**
     * Lista de cobros con filtros; los totales cubren todo el resultado, no solo la página visible.
     */
    public function index(Request $request)
    {
        $this->requireAnyPermission(['cash.view', 'reports.view']);

        $filtros = $this->filtros($request);
        $base = $this->consulta($filtros);

        $resumen = (clone $base)
            ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(' . self::NETO . '), 0) as total, COALESCE(SUM(cobros.vuelto), 0) as vuelto')
            ->toBase()
            ->first();

        $porMetodo = (clone $base)
            ->selectRaw('alquileres.metodo_pago as metodo, COUNT(*) as cantidad, COALESCE(SUM(' . self::NETO . '), 0) as total')
            ->groupBy('alquileres.metodo_pago')
            ->toBase()
            ->get()
            ->groupBy(fn ($fila) => $this->claveMetodo($fila->metodo))
            ->map(fn ($filas, $clave) => (object) [
                'clave' => $clave,
                'nombre' => $this->nombreMetodo($clave),
                'cantidad' => (int) $filas->sum('cantidad'),
                'total' => (float) $filas->sum('total'),
            ])
            ->sortByDesc('cantidad')
            ->values();

        $topPeliculas = (clone $base)
            ->selectRaw('peliculas.titulo as titulo, COUNT(*) as cantidad, COALESCE(SUM(' . self::NETO . '), 0) as total')
            ->groupBy('peliculas.id', 'peliculas.titulo')
            ->orderByDesc('total')
            ->limit(6)
            ->toBase()
            ->get();

        $cobros = (clone $base)
            ->select('cobros.*')
            ->with(['alquiler.pelicula', 'alquiler.sala', 'registradoPor'])
            ->orderByDesc('cobros.fecha_cobro')
            ->orderByDesc('cobros.id')
            ->paginate(15)
            ->withQueryString();

        $responsables = User::whereIn('id', Cobro::query()->whereNotNull('user_id')->select('user_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('cobros.index', [
            'cobros' => $cobros,
            'resumen' => $resumen,
            'porMetodo' => $porMetodo,
            'topPeliculas' => $topPeliculas,
            'responsables' => $responsables,
            'filtros' => $filtros,
            'metodos' => collect(self::METODOS)->map(fn ($metodo) => $metodo[0])->all(),
            'consulta' => $this->parametros($filtros),
        ]);
    }

    /**
     * Registra un cobro manual de un servicio pendiente, calculando el vuelto.
     */
    public function store(Request $request)
    {
        $this->requireAnyPermission(['services.charge']);

        $request->validate([
            'alquiler_id' => 'required|exists:alquileres,id',
            'monto' => 'required|numeric|min:0',
        ]);

        // Buscar el alquiler correspondiente
        $alquiler = Alquiler::findOrFail($request->alquiler_id);

        if ($alquiler->estado === 'pagado') {
            throw ValidationException::withMessages(['alquiler_id' => 'Este servicio ya está pagado.']);
        }

        // Obtener el precio de la película
        $precioPelicula = (float) $alquiler->precio;

        if ((float) $request->monto < $precioPelicula) {
            throw ValidationException::withMessages(['monto' => 'El monto no cubre el precio del servicio.']);
        }

        // Registrar el cobro
        Cobro::create([
            'alquiler_id' => $alquiler->id,
            'monto' => $request->monto,
            'vuelto' => (float) $request->monto - $precioPelicula,
            'user_id' => auth()->id(),
            'fecha_cobro' => now(),
        ]);

        // Actualizar el estado del alquiler a "pagado"
        $alquiler->estado = 'pagado';
        $alquiler->save();

        AuditLogger::log(
            'services.charged',
            $alquiler,
            [
                'alquiler_id' => $alquiler->id,
                'cliente' => $alquiler->cliente,
                'monto' => (float) $request->monto,
                'responsable_id' => auth()->id(),
            ],
            'Cobró un servicio desde el módulo de cobros.'
        );

        return back()->with('success', 'Cobro registrado correctamente.');
    }

    public function exportToPDF(Request $request)
    {
        $this->requireAnyPermission(['cash.view', 'reports.view']);

        $filtros = $this->filtros($request);
        $cobros = $this->paraExportar($filtros);
        $branding = PdfBranding::report('Reporte de cobros', $this->textoRango($filtros), [
            ['label' => 'Fecha de emisión', 'value' => now('America/Lima')->format('d/m/Y H:i')],
            ['label' => 'Total cobros', 'value' => $cobros->count() . ' registros'],
            ['label' => 'Total cobrado', 'value' => 'S/ ' . number_format($cobros->sum(fn ($cobro) => $this->neto($cobro)), 2)],
        ]);

        $pdf = Pdf::loadView('cobros.pdf', compact('cobros', 'branding'));

        return $pdf->stream('cobros.pdf');
    }

    public function exportExcel(Request $request)
    {
        $this->requireAnyPermission(['cash.view', 'reports.view']);

        $filas = $this->paraExportar($this->filtros($request))->map(fn (Cobro $cobro) => [
            'ID' => $cobro->id,
            'Fecha' => optional($cobro->fecha_cobro)->format('d/m/Y H:i'),
            'Cliente' => $cobro->alquiler->cliente ?? '',
            'Película' => $cobro->alquiler?->pelicula?->titulo ?? '',
            'Sala' => $cobro->alquiler?->sala?->nombre ?? '',
            'Método' => $this->nombreMetodo($this->claveMetodo($cobro->alquiler?->metodo_pago)),
            'Pagado' => (float) $cobro->monto,
            'Vuelto' => (float) $cobro->vuelto,
            'Cobrado' => $this->neto($cobro),
            'Responsable' => $cobro->registradoPor?->name ?? 'Sin registrar',
        ]);

        return ExcelConDiseno::desdeFilas('Reporte de cobros', $this->textoRango($this->filtros($request)), $filas, [
            'ID' => 'entero',
            'Fecha' => 'fechahora',
            'Pagado' => 'soles',
            'Vuelto' => 'soles',
            'Cobrado' => 'soles',
        ])->descargar('cobros_' . now('America/Lima')->format('Ymd_His') . '.xlsx');
    }

    private function paraExportar(array $filtros)
    {
        return $this->consulta($filtros)
            ->select('cobros.*')
            ->with(['alquiler.pelicula', 'alquiler.sala', 'registradoPor'])
            ->orderByDesc('cobros.fecha_cobro')
            ->orderByDesc('cobros.id')
            ->get();
    }

    protected function filtros(Request $request): array
    {
        ['desde' => $desde, 'hasta' => $hasta, 'todo' => $todo] = RangoFechas::desdeRequest($request);

        $metodo = (string) $request->input('metodo');

        return [
            'desde' => $desde,
            'hasta' => $hasta,
            'todo' => $todo,
            'metodo' => array_key_exists($metodo, self::METODOS) || $metodo === 'otros' ? $metodo : '',
            'responsable' => $request->integer('responsable') ?: null,
            'buscar' => trim((string) $request->input('buscar')),
        ];
    }

    private function parametros(array $filtros): array
    {
        return array_filter([
            'desde' => $filtros['desde']?->toDateString(),
            'hasta' => $filtros['hasta']?->toDateString(),
            'rango' => $filtros['todo'] ? 'todo' : null,
            'metodo' => $filtros['metodo'] ?: null,
            'responsable' => $filtros['responsable'],
            'buscar' => $filtros['buscar'] ?: null,
        ]);
    }

    protected function consulta(array $filtros): Builder
    {
        $conocidos = collect(self::METODOS)->flatMap(fn ($metodo) => $metodo[1])->values()->all();

        return Cobro::query()
            ->leftJoin('alquileres', 'cobros.alquiler_id', '=', 'alquileres.id')
            ->leftJoin('peliculas', 'alquileres.pelicula_id', '=', 'peliculas.id')
            ->when($filtros['desde'], fn ($q, $desde) => $q->where('cobros.fecha_cobro', '>=', $desde->copy()->startOfDay()->toDateTimeString()))
            ->when($filtros['hasta'], fn ($q, $hasta) => $q->where('cobros.fecha_cobro', '<=', $hasta->copy()->endOfDay()->toDateTimeString()))
            ->when($filtros['responsable'], fn ($q, $id) => $q->where('cobros.user_id', $id))
            ->when($filtros['metodo'] === 'otros', fn ($q) => $q->where(fn ($w) => $w->whereNull('alquileres.metodo_pago')->orWhereNotIn('alquileres.metodo_pago', $conocidos)))
            ->when($filtros['metodo'] && $filtros['metodo'] !== 'otros', fn ($q) => $q->whereIn('alquileres.metodo_pago', self::METODOS[$filtros['metodo']][1]))
            ->when($filtros['buscar'], fn ($q, $texto) => $q->where(fn ($w) => $w
                ->where('alquileres.cliente', 'like', '%' . $texto . '%')
                ->orWhere('peliculas.titulo', 'like', '%' . $texto . '%')));
    }

    protected function claveMetodo(?string $metodo): string
    {
        $metodo = strtolower(trim((string) $metodo));

        foreach (self::METODOS as $clave => [, $valores]) {
            if (in_array($metodo, $valores, true)) {
                return $clave;
            }
        }

        return 'otros';
    }

    protected function nombreMetodo(string $clave): string
    {
        return self::METODOS[$clave][0] ?? 'Otros';
    }

    private function neto(Cobro $cobro): float
    {
        return max(0, (float) $cobro->monto - (float) $cobro->vuelto);
    }

    private function textoRango(array $filtros): string
    {
        if (! $filtros['desde'] && ! $filtros['hasta']) {
            return 'Todos los cobros registrados.';
        }

        return 'Del ' . ($filtros['desde']?->format('d/m/Y') ?? 'inicio') . ' al ' . ($filtros['hasta']?->format('d/m/Y') ?? 'hoy') . '.';
    }
}
