<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\ClienteController;
use App\Models\Alquiler;
use App\Models\Cliente;
use App\Models\Venta;
use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use App\Support\ClientLoyaltyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Clientes para la app móvil, con las mismas reglas que la web. */
class ClienteApiController extends ClienteController
{
    public function lista(Request $request): JsonResponse
    {
        $filtro = (string) $request->input('filtro', 'todos');
        if (! in_array($filtro, ['todos', 'nuevos', 'cumple_hoy', 'cumple_mes', 'frecuentes', 'inactivos', 'duplicados'], true)) {
            $filtro = 'todos';
        }

        $pagina = $this->consultaClientes(trim((string) $request->input('search')), $filtro)
            ->paginate(min(50, max(5, $request->integer('por_pagina', 20))));
        $pagina->getCollection()->transform(fn (Cliente $c) => $this->fila($this->decorarCliente($c)));

        return response()->json([
            'success' => true,
            'estadisticas' => $this->estadisticasClientes(),
            'data' => $pagina,
        ]);
    }

    public function ficha(Cliente $cliente): JsonResponse
    {
        $servicios = $this->rentalsQueryFor($cliente)->with(['pelicula:id,titulo', 'sala:id,nombre'])->latest('id')->limit(15)->get();
        $ventas = $this->salesQueryFor($cliente)->with('detalles.producto:id,nombre')->latest('id')->limit(15)->get();

        return response()->json([
            'success' => true,
            'data' => [
                'cliente' => $this->datos($cliente),
                'metricas' => collect($this->metricasCliente($cliente))
                    ->map(fn ($v) => $v instanceof \DateTimeInterface ? $v->setTimezone(new \DateTimeZone('America/Lima'))->format(DATE_ATOM) : $v),
                'fidelidad' => ClientLoyaltyService::status($cliente),
                'productos_favoritos' => $this->productosFavoritos($cliente)->map(fn ($p) => [
                    'nombre' => $p->nombre, 'cantidad' => (int) $p->cantidad_total, 'total' => (float) $p->total,
                ])->values(),
                'servicios' => $servicios->map(fn (Alquiler $a) => [
                    'id' => $a->id,
                    'pelicula' => $a->pelicula?->titulo,
                    'sala' => $a->sala?->nombre,
                    'precio' => (float) $a->precio,
                    'estado' => $a->estado,
                    'fecha' => $a->created_at?->timezone('America/Lima')->toIso8601String(),
                ])->values(),
                'ventas' => $ventas->map(fn (Venta $v) => [
                    'id' => $v->id,
                    'total' => (float) $v->total,
                    'estado' => $v->estado,
                    'productos' => $v->detalles->map(fn ($d) => ($d->cantidad ?? 1) . ' × ' . ($d->producto->nombre ?? 'Producto'))->implode(', '),
                    'fecha' => $v->created_at?->timezone('America/Lima')->toIso8601String(),
                ])->values(),
                'posibles_duplicados' => $this->possibleDuplicatesFor($cliente)->map(fn (Cliente $c) => $this->datos($c))->values(),
            ],
        ]);
    }

    public function guardar(Request $request): JsonResponse
    {
        $validated = $this->validateCliente($request);
        $cliente = new Cliente();
        $this->fillCliente($cliente, $validated);
        $cliente->save();

        AuditLogger::log('clients.created', $cliente, ['cliente_id' => $cliente->id, 'dni' => $cliente->dni], 'Creo una ficha de cliente.');

        return response()->json(['success' => true, 'message' => 'Cliente registrado correctamente.', 'data' => $this->datos($cliente)], 201);
    }

    public function actualizar(Request $request, Cliente $cliente): JsonResponse
    {
        $validated = $this->validateCliente($request, $cliente);
        $this->fillCliente($cliente, $validated);
        $cliente->save();

        AuditLogger::log('clients.updated', $cliente, ['cliente_id' => $cliente->id, 'dni' => $cliente->dni], 'Actualizo una ficha de cliente.');

        return response()->json(['success' => true, 'message' => 'Cliente actualizado correctamente.', 'data' => $this->datos($cliente)]);
    }

    public function eliminar(Request $request, Cliente $cliente): JsonResponse
    {
        $validated = $this->validarSeguridad($request, 'eliminación');
        if (! AdminCodeGuard::validate($validated['codigo_admin'])) {
            return response()->json(['success' => false, 'message' => AdminCodeGuard::errorMessage()], 422);
        }

        AuditLogger::log('clients.deleted', $cliente, [
            'cliente_id' => $cliente->id, 'dni' => $cliente->dni, 'observacion_seguridad' => $validated['observacion_seguridad'],
        ], 'Elimino una ficha de cliente.');
        $cliente->delete();

        return response()->json(['success' => true, 'message' => 'Cliente eliminado correctamente.']);
    }

    public function fusionar(Request $request, Cliente $cliente): JsonResponse
    {
        $request->validate(['target_client_id' => ['required', 'integer', Rule::exists('clientes', 'id'), Rule::notIn([$cliente->id])]], [
            'target_client_id.not_in' => 'Debes elegir una ficha distinta para fusionar.',
        ]);
        $validated = $this->validarSeguridad($request, 'fusión');
        if (! AdminCodeGuard::validate($validated['codigo_admin'])) {
            return response()->json(['success' => false, 'message' => AdminCodeGuard::errorMessage()], 422);
        }

        $destino = Cliente::findOrFail($request->integer('target_client_id'));
        $this->fusionarClientes($cliente, $destino, $validated['observacion_seguridad']);

        return response()->json(['success' => true, 'message' => 'Clientes fusionados correctamente.', 'data' => $this->datos($destino->refresh())]);
    }

    public function reporte(): JsonResponse
    {
        $datos = $this->datosReporteClientes();

        return response()->json([
            'success' => true,
            'data' => [
                'resumen' => $datos['summary'],
                'ranking' => collect($datos['ranking'])->map(fn ($fila) => [
                    'cliente' => $this->datos($fila['cliente']),
                    'servicios' => (int) $fila['servicios_total'],
                    'en_curso' => (int) $fila['servicios_pendientes'],
                    'compras' => (int) $fila['ventas_total'],
                    'gasto' => (float) $fila['gasto_total'],
                    'ultima_visita' => $fila['ultima_visita_at']?->timezone('America/Lima')->toIso8601String(),
                ])->values(),
                'cumpleanos' => $datos['cumpleanerosMes']->map(fn (Cliente $c) => $this->datos($c))->values(),
                'duplicados' => $datos['duplicateGroups']->map(fn ($g) => [
                    'tipo' => $g['type'],
                    'etiqueta' => $g['label'],
                    'clientes' => $g['members']->map(fn (Cliente $c) => $this->datos($c))->values(),
                ])->values(),
            ],
        ]);
    }

    private function validarSeguridad(Request $request, string $accion): array
    {
        return $request->validate([
            'codigo_admin' => 'required|string',
            'observacion_seguridad' => 'required|string|min:8|max:255',
        ], [
            'codigo_admin.required' => 'Ingresa el código admin.',
            'observacion_seguridad.required' => "Escribe el motivo de la $accion.",
            'observacion_seguridad.min' => 'El motivo debe tener al menos 8 caracteres.',
        ]);
    }

    private function datos(Cliente $c): array
    {
        $correo = $c->email && ! str_ends_with((string) $c->email, '@cliente.local') ? $c->email : null;

        return [
            'id' => $c->id,
            'dni' => $c->dni,
            'nombre' => $c->nombre_completo ?: $c->nombre,
            'telefono' => $c->telefono,
            'email' => $correo,
            'fecha_nacimiento' => $c->fecha_nacimiento?->format('Y-m-d'),
            'cumple_hoy' => $c->fecha_nacimiento?->format('m-d') === now('America/Lima')->format('m-d'),
            'whatsapp' => $this->whatsappUrl($c->telefono),
            'creado' => $c->created_at?->timezone('America/Lima')->toIso8601String(),
        ];
    }

    private function fila(Cliente $c): array
    {
        return $this->datos($c) + [
            'servicios' => (int) $c->servicios_registrados_count,
            'en_curso' => (int) $c->servicios_pendientes_count,
            'ultima_visita' => $c->ultima_visita_at ? \Carbon\Carbon::parse($c->ultima_visita_at)->timezone('America/Lima')->toIso8601String() : null,
            'frecuente' => (bool) $c->es_frecuente,
            'inactivo' => (bool) $c->es_inactivo,
            'fidelidad' => $c->loyalty_status,
        ];
    }
}
