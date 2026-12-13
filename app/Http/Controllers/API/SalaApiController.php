<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Sala;
use Illuminate\Http\Request;

class SalaApiController extends Controller
{
    public function index(Request $request)
    {
        // La función que se está dando en cada sala, para mostrarla en su tarjeta
        $query = Sala::query()->with(['alquilerActivo.pelicula:id,titulo,imagen_estreno'])->orderByDesc('id');

        if ($request->filled('search')) {
            $query->where('nombre', 'like', '%' . $request->input('search') . '%');
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->input('tipo'));
        }

        $salas = $query->paginate($this->porPagina($request));
        $salas->getCollection()->transform(fn (Sala $sala) => $this->mapRoom($sala));

        return response()->json([
            'success' => true,
            'data' => $salas,
        ]);
    }

    /** Detalle de la sala: lo que se da ahora, lo de hoy, últimos servicios e ingresos. */
    public function show(Sala $sala)
    {
        $sala->load(['alquilerActivo.pelicula:id,titulo,imagen_estreno', 'alquilerActivo.clienteRegistro', 'alquilerActivo.registradoPor:id,name']);
        $hoy = now('America/Lima');
        $servicios = $sala->alquileres();

        $ultimos = (clone $servicios)->with('pelicula:id,titulo')->latest('id')->take(6)->get()
            ->map(fn (\App\Models\Alquiler $a) => [
                'id' => $a->id,
                'pelicula' => $a->pelicula?->titulo,
                'cliente' => $a->cliente,
                'fecha' => optional($a->created_at)->toISOString(),
                'hora_entrada' => $a->hora_entrada,
                'hora_salida' => $a->hora_salida,
                'precio' => (float) $a->precio,
                'estado' => $a->estado,
            ])->values();

        $activo = $sala->alquilerActivo;

        return response()->json([
            'success' => true,
            'data' => $this->mapRoom($sala) + [
                'cliente_actual' => $activo ? ($activo->clienteRegistro?->nombre_completo ?: $activo->cliente) : null,
                'registrado_por' => $activo?->registradoPor?->name,
                'servicios_hoy' => (clone $servicios)->whereBetween('created_at', [$hoy->copy()->startOfDay()->utc(), $hoy->copy()->endOfDay()->utc()])->count(),
                'servicios_total' => (clone $servicios)->count(),
                'ingresos_mes' => round((float) (clone $servicios)->where('estado', 'pagado')
                    ->whereBetween('created_at', [$hoy->copy()->startOfMonth()->utc(), $hoy->copy()->endOfMonth()->utc()])->sum('precio'), 2),
                'ultimos_servicios' => $ultimos,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'capacidad' => 'required|integer|min:1',
            'tipo' => 'required|string|max:100',
            'estado' => 'required|string|max:50',
        ]);

        $sala = Sala::create($this->normalizar($validated));

        return response()->json([
            'success' => true,
            'message' => 'Sala creada correctamente.',
            'data' => $this->mapRoom($sala),
        ], 201);
    }

    public function update(Request $request, Sala $sala)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'capacidad' => 'required|integer|min:1',
            'tipo' => 'required|string|max:100',
            'estado' => 'required|string|max:50',
        ]);

        $sala->update($this->normalizar($validated));
        if ($sala->estado !== 'mantenimiento') {
            \App\Support\EstadoRecursos::sala($sala->id);
        }

        return response()->json([
            'success' => true,
            'message' => 'Sala actualizada correctamente.',
            'data' => $this->mapRoom($sala->fresh()),
        ]);
    }

    public function destroy(Request $request, Sala $sala)
    {
        // Igual que en la web: código admin y sin borrar lo que tiene historial
        $request->validate(['codigo_admin' => 'required|string'], ['codigo_admin.required' => 'Ingresa el código admin.']);
        if (! \App\Support\AdminCodeGuard::validate($request->input('codigo_admin'))) {
            return response()->json(['success' => false, 'message' => \App\Support\AdminCodeGuard::errorMessage()], 422);
        }
        if ($motivo = app(\App\Http\Controllers\SalaController::class)->motivoNoEliminable($sala)) {
            return response()->json(['success' => false, 'message' => $motivo], 422);
        }

        \App\Support\AuditLogger::log('rooms.deleted', $sala, ['id' => $sala->id, 'nombre' => $sala->nombre], 'Eliminó una sala desde la app.');
        $sala->delete();

        return response()->json([
            'success' => true,
            'message' => 'Sala eliminada correctamente.',
        ]);
    }

    /** La función en curso: película, póster y desde/hasta qué hora. */
    private function servicioActual(Sala $sala): ?array
    {
        $activo = $sala->relationLoaded('alquilerActivo') ? $sala->alquilerActivo : $sala->alquilerActivo()->with('pelicula:id,titulo,imagen_estreno')->first();

        if (! $activo) {
            return null;
        }

        [$inicio, $fin] = $activo->horario();

        return [
            'id' => $activo->id,
            'pelicula' => $activo->pelicula?->titulo,
            'poster' => $activo->pelicula?->imagen_estreno ? \App\Support\ImagenMovil::url($activo->pelicula->imagen_estreno) : null,
            'cliente' => $activo->cliente,
            'inicio' => $inicio->toIso8601String(),
            'fin' => $fin->toIso8601String(),
        ];
    }

    /** Como en la web: tipo VIP o Normal; "ocupada" no se elige a mano, la marcan los servicios. */
    private function normalizar(array $datos): array
    {
        $datos['tipo'] = strtoupper(trim((string) $datos['tipo'])) === 'VIP' ? 'VIP' : 'Normal';
        $datos['estado'] = strtolower(trim((string) $datos['estado'])) === 'mantenimiento' ? 'mantenimiento' : 'disponible';

        return $datos;
    }

    private function mapRoom(Sala $sala): array
    {
        return [
            'id' => $sala->id,
            'nombre' => $sala->nombre,
            'capacidad' => (int) $sala->capacidad,
            'tipo' => $sala->tipo,
            'estado' => $sala->estado,
            'servicio_actual' => $this->servicioActual($sala),
            'created_at' => optional($sala->created_at)->toISOString(),
            'updated_at' => optional($sala->updated_at)->toISOString(),
        ];
    }
}
