<?php

namespace App\Http\Controllers;

use App\Models\Sala;
use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use App\Support\EstadoRecursos;
use App\Support\PdfBranding;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Log;

class SalaController extends Controller
{
    public function index(Request $request)
    {
        $this->requireAnyPermission(['rooms.view']);

        $search = $request->query('q');
        $requestedState = $request->query('estado');
        $requestedType = $request->query('tipo');

        $filters = [
            'q' => is_string($search) ? trim($search) : '',
            'estado' => in_array($requestedState, ['disponible', 'ocupado', 'mantenimiento'], true)
                ? $requestedState
                : null,
            'tipo' => in_array($requestedType, ['Normal', 'VIP'], true)
                ? $requestedType
                : null,
        ];

        $salas = Sala::query()
            ->with([
                'alquilerActivo.pelicula',
                'alquilerActivo.clienteRegistro',
                'alquilerActivo.registradoPor',
                'alquilerActivo.productos',
            'alquilerActivo.ventas.detalles.producto',
            ])
            ->when($filters['q'], function ($query, $search) {
                $query->where('nombre', 'like', '%' . $search . '%');
            })
            ->when($filters['estado'], function ($query, $estado) {
                $query->whereRaw('LOWER(estado) = ?', [$estado]);
            })
            ->when($filters['tipo'], function ($query, $tipo) {
                $query->whereRaw('LOWER(tipo) = ?', [strtolower($tipo)]);
            })
            ->withCount([
                'alquileres',
                'alquileres as servicios_hoy' => fn ($q) => $q->whereDate('created_at', today()),
            ])
            ->orderByRaw("CASE LOWER(estado) WHEN 'ocupado' THEN 1 WHEN 'disponible' THEN 2 WHEN 'mantenimiento' THEN 3 ELSE 4 END")
            ->orderBy('nombre')
            ->paginate(9)
            ->withQueryString();

        $roomInventory = Sala::query()->get(['estado', 'capacidad']);
        $roomSummary = [
            'total' => $roomInventory->count(),
            'disponibles' => $roomInventory->filter(fn (Sala $sala) => strtolower((string) $sala->estado) === 'disponible')->count(),
            'ocupadas' => $roomInventory->filter(fn (Sala $sala) => strtolower((string) $sala->estado) === 'ocupado')->count(),
            'mantenimiento' => $roomInventory->filter(fn (Sala $sala) => strtolower((string) $sala->estado) === 'mantenimiento')->count(),
            'aforo' => (int) $roomInventory->sum('capacidad'),
        ];

        return view('salas.index', compact('salas', 'filters', 'roomSummary'));
    }

    public function create()
    {
        $this->requireAnyPermission(['rooms.create']);

        return view('salas.create');
    }

    public function store(Request $request)
    {
        $this->requireAnyPermission(['rooms.create']);

        $request->validate([
            'nombre' => 'required|string|max:255|unique:salas,nombre',
            'capacidad' => 'required|integer|min:1',
            'tipo' => 'required|string',
            'estado' => 'required|string',
        ]);

        $data = $request->only(['nombre', 'capacidad']);
        $data['tipo'] = strtoupper(trim((string) $request->input('tipo'))) === 'VIP' ? 'VIP' : 'Normal';
        $data['estado'] = $this->normalizeSalaState($request->input('estado'));

        Sala::create($data);

        return redirect()
            ->route('salas.index')
            ->with('success', 'Sala creada con exito.');
    }

    public function show(Sala $sala)
    {
        $this->requireAnyPermission(['rooms.view']);

        // Las salas se administran desde el listado; no tienen ficha propia.
        return redirect()->route('salas.index');
    }

    public function edit(Sala $sala)
    {
        $this->requireAnyPermission(['rooms.edit']);

        $sala->load(['alquilerActivo.pelicula', 'alquilerActivo.clienteRegistro']);
        $servicios = $sala->alquileres();
        $resumen = [
            'servicios' => (clone $servicios)->count(),
            'ingresos' => (float) (clone $servicios)->where('estado', 'pagado')->sum('precio'),
            'ultimo' => (clone $servicios)->latest('created_at')->value('created_at'),
        ];

        return view('salas.edit', compact('sala', 'resumen'));
    }

    public function update(Request $request, Sala $sala)
    {
        $this->requireAnyPermission(['rooms.edit']);

        $request->validate([
            'nombre' => 'required|string|max:255',
            'capacidad' => 'required|integer|min:1',
            'tipo' => 'required|string',
            'estado' => 'required|string',
        ]);

        $data = $request->only(['nombre', 'capacidad']);
        $data['tipo'] = strtoupper(trim((string) $request->input('tipo'))) === 'VIP' ? 'VIP' : 'Normal';
        $data['estado'] = $this->normalizeSalaState($request->input('estado'));

        // "Ocupada" no se elige a mano: la marca el sistema según los servicios en curso.
        if ($data['estado'] !== 'mantenimiento') {
            $data['estado'] = 'disponible';
        }

        $sala->update($data);

        if ($data['estado'] !== 'mantenimiento') {
            EstadoRecursos::sala($sala->id);
        }

        return redirect()
            ->route('salas.index')
            ->with('success', 'Sala actualizada con éxito.');
    }

    public function destroy(Sala $sala)
    {
        $request = request();
        $user = $request->user();

        if (! $user || ! $user->can('rooms.delete')) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'No tienes permiso para eliminar.'], 403);
            }

            return redirect()
                ->route('salas.index')
                ->withErrors(['error' => 'No tienes permiso para eliminar.']);
        }

        if (! AdminCodeGuard::validate($request->input('codigo_admin'))) {
            if ($request->expectsJson()) {
                return response()->json(['error' => AdminCodeGuard::errorMessage()], 401);
            }

            return redirect()
                ->route('salas.index')
                ->withErrors(['error' => AdminCodeGuard::errorMessage()]);
        }

        if ($motivo = $this->motivoNoEliminable($sala)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => $motivo], 422);
            }

            return redirect()->route('salas.index')->withErrors(['error' => $motivo]);
        }

        AuditLogger::log(
            'rooms.deleted',
            $sala,
            [
                'sala_id' => $sala->id,
                'nombre' => $sala->nombre,
            ],
            'Elimino una sala.'
        );
        $sala->delete();

        return redirect()
            ->route('salas.index')
            ->with('success', 'Sala eliminada con exito.');
    }

    public function eliminarConCodigo(Request $request, $id)
    {
        if (! $this->userCan('rooms.delete')) {
            return response()->json(['error' => 'No tienes permiso para eliminar.'], 403);
        }

        $request->validate([
            'codigo_admin' => 'required|string',
        ]);

        if (! AdminCodeGuard::validate($request->codigo_admin)) {
            return response()->json(['error' => AdminCodeGuard::errorMessage()], 401);
        }

        $sala = Sala::find($id);
        if (! $sala) {
            return response()->json(['error' => 'Sala no encontrada.'], 404);
        }

        if ($motivo = $this->motivoNoEliminable($sala)) {
            return response()->json(['error' => $motivo], 422);
        }

        AuditLogger::log(
            'rooms.deleted',
            $sala,
            [
                'sala_id' => $sala->id,
                'nombre' => $sala->nombre,
            ],
            'Elimino una sala.'
        );
        $sala->delete();
        Log::info("Sala {$id} eliminada por user_id=" . $request->user()->id);

        return response()->json(['success' => 'Sala eliminada correctamente.']);
    }

    public function boot()
    {
        Paginator::useBootstrapFive();
    }

    public function exportToPDF()
    {
        $this->requireAnyPermission(['rooms.view']);

        $salas = Sala::all();
        $branding = PdfBranding::report('Reporte de salas', 'Infraestructura y disponibilidad de salas de cine.', [
            ['label' => 'Fecha de emision', 'value' => now('America/Lima')->format('d/m/Y H:i')],
            ['label' => 'Total de salas', 'value' => $salas->count() . ' salas'],
            ['label' => 'Generado por', 'value' => auth()->user()->name ?? 'Sistema'],
        ]);

        $pdf = Pdf::loadView('salas.pdf', compact('salas', 'branding'));

        return $pdf->stream('salas.pdf');
    }

    public function apiSalas(Request $request)
    {
        $perPage = $this->porPagina($request, 8);
        $page = $request->get('page', 1);
        $search = $request->get('search');

        $query = Sala::orderByDesc('id');

        if ($search) {
            $query->where('nombre', 'like', '%' . $search . '%');
        }

        $salas = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $salas,
        ]);
    }

    /**
     * La FK alquileres.sala_id borra en cascada: eliminar una sala con historial
     * borraría sus servicios y cobros. En ese caso se impide y se sugiere mantenimiento.
     */
    public function motivoNoEliminable(Sala $sala): ?string
    {
        $servicios = $sala->alquileres()->count();

        if ($servicios === 0) {
            return null;
        }

        return "No se puede eliminar: la sala tiene {$servicios} servicio(s) registrados y se perdería ese historial. "
            . 'Ponla en mantenimiento para dejar de usarla.';
    }

    private function normalizeSalaState(?string $state): string
    {
        return match (strtolower(trim((string) $state))) {
            'disponible' => 'disponible',
            'ocupado', 'ocupada' => 'ocupado',
            'mantenimiento' => 'mantenimiento',
            default => 'disponible',
        };
    }
}
