<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\AlquilerController as WebAlquilerController;
use App\Http\Controllers\Controller;
use App\Models\Alquiler;
use App\Models\Cobro;
use App\Models\Pelicula;
use App\Models\Sala;
use App\Support\EstadoRecursos;
use App\Support\ClienteLookupCache;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AlquilerApiController extends Controller
{
    public function index(Request $request)
    {
        $query = Alquiler::with(['pelicula:id,titulo', 'sala:id,nombre,tipo'])
            // Productos cargados que se cobran junto con el servicio
            ->withSum(['ventas as productos_pendientes' => fn ($ventas) => $ventas->where('estado', 'pendiente')], 'total')
            ->orderByDesc('id');

        if ($request->filled('cliente')) {
            $query->where('cliente', 'like', '%' . $request->input('cliente') . '%');
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('pelicula_id')) {
            $query->where('pelicula_id', $request->integer('pelicula_id'));
        }

        if ($request->filled('sala_id')) {
            $query->where('sala_id', $request->integer('sala_id'));
        }

        $alquileres = $query->paginate($this->porPagina($request));
        $alquileres->getCollection()->transform(fn (Alquiler $alquiler) => $this->mapRental($alquiler));

        return response()->json([
            'success' => true,
            'data' => $alquileres,
        ]);
    }

    public function show(Alquiler $alquiler)
    {
        return response()->json([
            'success' => true,
            'data' => $this->mapRental($alquiler->load(['pelicula:id,titulo', 'sala:id,nombre,tipo'])),
        ]);
    }

    /**
     * Registra el servicio con la misma función que la web: caja abierta, cupones,
     * visita gratis por fidelidad, cortesía de cumpleaños, funciones que pasan la medianoche y auditoría.
     */
    public function store(Request $request)
    {
        $request->headers->set('Accept', 'application/json');
        $respuesta = app(WebAlquilerController::class)->store($request);

        if ($respuesta->getStatusCode() !== 201) {
            return $respuesta;
        }

        $alquiler = Alquiler::with(['pelicula:id,titulo', 'sala:id,nombre,tipo'])->findOrFail($respuesta->getData(true)['data']['id']);

        return response()->json([
            'success' => true,
            'message' => 'Servicio registrado correctamente.',
            'data' => $this->mapRental($alquiler),
        ], 201);
    }

    /** Lo que necesita la pantalla de nuevo servicio antes de empezar. */
    public function preparar()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'caja_abierta' => (bool) \App\Support\CajaGuard::cajaAbierta(),
                'puede_abrir_caja' => (bool) auth()->user()?->can('cash.open'),
                'salas' => Sala::orderBy('nombre')->get()->map(fn (Sala $s) => [
                    'id' => $s->id,
                    'nombre' => $s->nombre,
                    'tipo' => $s->tipo,
                    'capacidad' => (int) $s->capacidad,
                    'estado' => strtolower((string) $s->estado),
                ])->values(),
            ],
        ]);
    }

    /** Busca al cliente por DNI (base local y RENIEC) y agrega su fidelidad y si cumple años hoy. */
    public function cliente(Request $request)
    {
        $request->headers->set('Accept', 'application/json');
        $respuesta = app(\App\Http\Controllers\DniController::class)->search($request);
        $datos = $respuesta->getData(true);
        $cliente = ! empty($datos['data']['cliente_id']) ? \App\Models\Cliente::find($datos['data']['cliente_id']) : null;

        $datos['data']['fidelidad'] = $cliente ? \App\Support\ClientLoyaltyService::status($cliente) : null;
        $datos['data']['telefono'] = $cliente?->telefono;

        return response()->json($datos, $respuesta->getStatusCode());
    }

    public function update(Request $request, Alquiler $alquiler)
    {
        $validated = $request->validate([
            'pelicula_id' => 'required|exists:peliculas,id',
            'sala_id' => 'required|exists:salas,id',
            'cliente' => 'required|string|max:255',
            'cliente_dni' => 'nullable|digits:8',
            'cliente_id' => 'nullable|exists:clientes,id',
            'hora_entrada' => 'required|date_format:H:i',
            'hora_salida' => 'required|date_format:H:i|after:hora_entrada',
            'precio' => 'required|numeric|min:0',
            'is_cumple' => 'sometimes|boolean',
        ]);

        $pelicula = Pelicula::findOrFail($validated['pelicula_id']);

        if ($pelicula->id !== $alquiler->pelicula_id && $pelicula->estado !== 'disponible') {
            return response()->json([
                'success' => false,
                'message' => 'La nueva pelicula no esta disponible para alquiler.',
            ], 422);
        }

        if ($this->roomHasConflict($validated['sala_id'], $validated['hora_entrada'], $validated['hora_salida'], $alquiler->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Esta sala ya esta ocupada en ese horario.',
            ], 422);
        }

        $oldMovieId = $alquiler->pelicula_id;
        $oldRoomId = $alquiler->sala_id;
        $payload = $this->buildRentalPayload($validated, (bool) ($validated['is_cumple'] ?? false));

        DB::transaction(function () use ($alquiler, $payload, $oldMovieId, $oldRoomId) {
            $alquiler->update($payload);

            if (! empty($payload['is_cumple']) && ! $alquiler->cobros()->exists()) {
                Cobro::create([
                    'alquiler_id' => $alquiler->id,
                    'monto' => 0,
                    'vuelto' => 0,
                    'user_id' => auth()->id(),
                    'fecha_cobro' => Carbon::now('America/Lima')->toDateTimeString(),
                ]);
            }

            $this->refreshMovieStatus($oldMovieId);
            $this->refreshRoomStatus($oldRoomId);
            $this->refreshMovieStatus($alquiler->pelicula_id);
            $this->refreshRoomStatus($alquiler->sala_id);
        });

        return response()->json([
            'success' => true,
            'message' => 'Alquiler actualizado correctamente.',
            'data' => $this->mapRental($alquiler->fresh(['pelicula:id,titulo', 'sala:id,nombre,tipo'])),
        ]);
    }

    public function destroy(Alquiler $alquiler)
    {
        $movieId = $alquiler->pelicula_id;
        $roomId = $alquiler->sala_id;

        DB::transaction(function () use ($alquiler, $movieId, $roomId) {
            $alquiler->delete();
            $this->refreshMovieStatus($movieId);
            $this->refreshRoomStatus($roomId);
        });

        return response()->json([
            'success' => true,
            'message' => 'Alquiler eliminado correctamente.',
        ]);
    }

    public function charge(Request $request, Alquiler $alquiler)
    {
        $request->headers->set('Accept', 'application/json');

        return app(WebAlquilerController::class)->cobrar($request, $alquiler->id);
    }

    private function mapRental(Alquiler $alquiler): array
    {
        $productos = round((float) ($alquiler->productos_pendientes ?? $alquiler->ventas()->where('estado', 'pendiente')->sum('total')), 2);
        [$inicio, $fin] = $alquiler->horario();

        return [
            'id' => $alquiler->id,
            'pelicula_id' => $alquiler->pelicula_id,
            'pelicula' => $alquiler->pelicula?->titulo,
            'sala_id' => $alquiler->sala_id,
            'sala' => $alquiler->sala?->nombre ?? $alquiler->sala?->tipo,
            'cliente_id' => $alquiler->cliente_id,
            'cliente' => $alquiler->cliente,
            'hora_entrada' => $alquiler->hora_entrada,
            'hora_salida' => $alquiler->hora_salida,
            'sala_tipo' => $alquiler->sala?->tipo,
            'precio' => (float) $alquiler->precio,
            'productos_pendientes' => $productos,
            // Lo mismo que se cobra en caja: un servicio ya pagado solo debe sus productos
            'total_cobrar' => round(($alquiler->estado === 'pagado' ? 0 : (float) $alquiler->precio) + $productos, 2),
            'inicio' => $inicio->toIso8601String(),
            'fin' => $fin->toIso8601String(),
            'admite_consumo' => $alquiler->admiteConsumo(),
            'metodo_pago' => $alquiler->metodo_pago,
            'estado' => $alquiler->estado,
            'is_cumple' => (bool) $alquiler->is_cumple,
            'created_at' => optional($alquiler->created_at)->toISOString(),
            'updated_at' => optional($alquiler->updated_at)->toISOString(),
        ];
    }

    private function roomHasConflict(int $roomId, string $horaEntrada, string $horaSalida, ?int $ignoreId = null): bool
    {
        return Alquiler::query()
            ->where('sala_id', $roomId)
            ->enCurso()
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->where(function ($query) use ($horaEntrada, $horaSalida) {
                $query->where('hora_entrada', '<', $horaSalida)
                    ->where('hora_salida', '>', $horaEntrada);
            })
            ->exists();
    }

    private function buildRentalPayload(array $validated, bool $isCumple): array
    {
        $payload = [
            'pelicula_id' => $validated['pelicula_id'],
            'sala_id' => $validated['sala_id'],
            'cliente_id' => $this->resolveClienteId(
                $validated['cliente_dni'] ?? null,
                $validated['cliente'] ?? null,
                $validated['cliente_id'] ?? null
            ),
            'cliente' => $validated['cliente'],
            'hora_entrada' => $validated['hora_entrada'],
            'hora_salida' => $validated['hora_salida'],
            'precio' => (float) $validated['precio'],
            'is_cumple' => $isCumple ? 1 : 0,
        ];

        if ($isCumple) {
            $payload['precio'] = 0;
            $payload['estado'] = 'pagado';
            $payload['metodo_pago'] = 'cumple';
        } else {
            $payload['estado'] = 'pendiente';
            $payload['metodo_pago'] = $validated['metodo_pago'] ?? null;
        }

        return $payload;
    }

    private function resolveClienteId(?string $dni, ?string $nombreCompleto, ?int $clienteId = null): ?int
    {
        if (filled($dni) && filled($nombreCompleto)) {
            $cliente = ClienteLookupCache::storeFromLookup((string) $dni, (string) $nombreCompleto);

            return $cliente->id;
        }

        return $clienteId;
    }

    private function refreshMovieStatus(?int $movieId): void
    {
        EstadoRecursos::pelicula($movieId);
    }

    private function refreshRoomStatus(?int $roomId): void
    {
        EstadoRecursos::sala($roomId);
    }
}
