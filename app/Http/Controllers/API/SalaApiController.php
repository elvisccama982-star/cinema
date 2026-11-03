<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Sala;
use Illuminate\Http\Request;

class SalaApiController extends Controller
{
    public function index(Request $request)
    {
        $query = Sala::query()->orderByDesc('id');

        if ($request->filled('search')) {
            $query->where('nombre', 'like', '%' . $request->input('search') . '%');
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->input('tipo'));
        }

        $salas = $query->paginate($request->integer('per_page', 20));
        $salas->getCollection()->transform(fn (Sala $sala) => $this->mapRoom($sala));

        return response()->json([
            'success' => true,
            'data' => $salas,
        ]);
    }

    public function show(Sala $sala)
    {
        return response()->json([
            'success' => true,
            'data' => $this->mapRoom($sala),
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

        $sala = Sala::create($validated);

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

        $sala->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Sala actualizada correctamente.',
            'data' => $this->mapRoom($sala->fresh()),
        ]);
    }

    public function destroy(Sala $sala)
    {
        $sala->delete();

        return response()->json([
            'success' => true,
            'message' => 'Sala eliminada correctamente.',
        ]);
    }

    private function mapRoom(Sala $sala): array
    {
        return [
            'id' => $sala->id,
            'nombre' => $sala->nombre,
            'capacidad' => (int) $sala->capacidad,
            'tipo' => $sala->tipo,
            'estado' => $sala->estado,
            'created_at' => optional($sala->created_at)->toISOString(),
            'updated_at' => optional($sala->updated_at)->toISOString(),
        ];
    }
}
