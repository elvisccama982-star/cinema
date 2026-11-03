<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Sala;
use App\Services\PeruDevsDniService;
use App\Support\ClienteLookupCache;
use App\Support\ClientLoyaltyService;
use Illuminate\Http\Request;

class DniController extends Controller
{
    public function __construct(private readonly PeruDevsDniService $dniService)
    {
    }

    public function index()
    {
        $this->requireAnyPermission(['services.create']);

        $selectedClienteId = (int) session()->getOldInput('cliente_id');
        $selectedCliente = $selectedClienteId > 0 ? Cliente::find($selectedClienteId) : null;

        return view('alquileres.create', [
            'salas' => Sala::where('estado', 'disponible')->get(),
            'data' => null,
            'clientesDni' => $this->clienteDniSuggestions(),
            'clientesQuickSearch' => $this->clienteQuickSearch(),
            'selectedCliente' => $selectedCliente,
            'selectedClienteLoyalty' => ClientLoyaltyService::status($selectedCliente),
        ]);
    }

    public function search(Request $request)
    {
        $this->requireAnyPermission(['services.create']);

        $request->validate([
            'dni' => 'required|digits:8',
        ]);

        $dni = trim((string) $request->input('dni'));

        $data = [
            'dni' => $dni,
            'cliente_id' => null,
            'nombre_completo' => null,
            'fecha_nacimiento' => null,
            'estado' => false,
            'is_cumple' => false,
            'fuente' => null,
            'mensaje' => null,
            'motivo' => null,
        ];

        $clienteLocal = ClienteLookupCache::findByDni($dni);

        if ($clienteLocal) {
            $data = $this->buildLocalPayload($clienteLocal);
        } else {
            $data = $this->fetchAndPersistFromApi($dni, $data);
        }

        $data['is_cumple'] = $this->isBirthdayToday($data['fecha_nacimiento'] ?? null);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => (bool) ($data['estado'] ?? false),
                'message' => $data['mensaje'] ?? null,
                'data' => $data,
            ]);
        }

        $selectedCliente = filled($data['cliente_id'] ?? null) ? Cliente::find($data['cliente_id']) : null;

        return view('alquileres.create', [
            'data' => $data,
            'salas' => Sala::where('estado', 'disponible')->get(),
            'clientesDni' => $this->clienteDniSuggestions(),
            'clientesQuickSearch' => $this->clienteQuickSearch(),
            'selectedCliente' => $selectedCliente,
            'selectedClienteLoyalty' => ClientLoyaltyService::status($selectedCliente),
        ]);
    }

    private function buildLocalPayload(Cliente $cliente): array
    {
        return [
            'dni' => $cliente->dni,
            'cliente_id' => $cliente->id,
            'nombre_completo' => $cliente->nombre_completo ?: $cliente->nombre,
            'fecha_nacimiento' => optional($cliente->fecha_nacimiento)->format('Y-m-d'),
            'estado' => filled($cliente->nombre_completo ?: $cliente->nombre),
            'is_cumple' => false,
            'fuente' => 'db',
            'mensaje' => 'base local.',
            'motivo' => null,
        ];
    }

    private function fetchAndPersistFromApi(string $dni, array $baseData): array
    {
        $lookup = $this->dniService->lookup($dni);

        if (! ($lookup['success'] ?? false)) {
            return array_merge($baseData, [
                'fuente' => 'api',
                'mensaje' => $lookup['mensaje'] ?? 'No se pudo completar la consulta del DNI.',
                'motivo' => $lookup['motivo'] ?? 'provider_error',
            ]);
        }

        $nombreCompleto = (string) $lookup['nombre_completo'];
        $fechaNacimiento = $lookup['fecha_nacimiento'] ?? null;
        $cliente = ClienteLookupCache::storeFromLookup($dni, $nombreCompleto, $fechaNacimiento, 'api');

        return [
            'dni' => $dni,
            'cliente_id' => $cliente->id,
            'nombre_completo' => $cliente->nombre_completo ?: $cliente->nombre,
            'fecha_nacimiento' => optional($cliente->fecha_nacimiento)->format('Y-m-d'),
            'estado' => true,
            'is_cumple' => false,
            'fuente' => 'api',
            'mensaje' => $lookup['mensaje'] ?? 'SUCCES',
            'motivo' => null,
        ];
    }

    private function isBirthdayToday(?string $fechaNacimiento): bool
    {
        $normalized = ClienteLookupCache::normalizeBirthDate($fechaNacimiento);

        if (! $normalized) {
            return false;
        }

        $today = now('America/Lima');
        $birthDate = \Carbon\Carbon::parse($normalized);

        return (int) $birthDate->day === (int) $today->day
            && (int) $birthDate->month === (int) $today->month;
    }

    private function clienteDniSuggestions()
    {
        return Cliente::query()
            ->whereNotNull('dni')
            ->orderByDesc('updated_at')
            ->limit(100)
            ->pluck('dni');
    }

    private function clienteQuickSearch()
    {
        return Cliente::query()
            ->select(['id', 'dni', 'nombre_completo', 'nombre', 'telefono', 'fecha_nacimiento'])
            ->orderByDesc('updated_at')
            ->limit(80)
            ->get();
    }
}
