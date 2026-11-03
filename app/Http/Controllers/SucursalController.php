<?php

namespace App\Http\Controllers;

use App\Models\Sucursal;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SucursalController extends Controller
{
    public function index()
    {
        $this->requireAnyPermission(['users.view', 'users.edit']);

        return view('sucursales.index', [
            'sucursales' => Sucursal::withCount('users')->orderBy('name')->get(),
            'usuariosSinSucursal' => User::whereNull('sucursal_id')->count(),
        ]);
    }

    public function create()
    {
        $this->requireAnyPermission(['users.edit']);

        // El alta se hace en el modal del listado.
        return redirect()->route('sucursales.index', ['nueva' => 1]);
    }

    public function store(Request $request)
    {
        $this->requireAnyPermission(['users.edit']);

        $this->normalizar($request);
        $validated = $request->validate($this->reglas(Rule::unique('sucursales', 'code')), $this->mensajes(), $this->atributos());

        $sucursal = Sucursal::create($validated + ['active' => $request->boolean('active')]);

        AuditLogger::log('branches.created', $sucursal, ['codigo' => $sucursal->code], 'Creó una sucursal.');

        return redirect()->route('sucursales.index')->with('success', "Sucursal {$sucursal->name} creada.");
    }

    public function edit(Sucursal $sucursale)
    {
        $this->requireAnyPermission(['users.edit']);

        return redirect()->route('sucursales.index', ['editar' => $sucursale->id]);
    }

    public function update(Request $request, Sucursal $sucursale)
    {
        $this->requireAnyPermission(['users.edit']);

        $this->normalizar($request);
        $validated = $request->validate(
            $this->reglas(Rule::unique('sucursales', 'code')->ignore($sucursale->id)),
            $this->mensajes(),
            $this->atributos()
        );

        $activa = $request->boolean('active');

        if (! $activa && $this->esLaUltimaActiva($sucursale)) {
            throw ValidationException::withMessages([
                'active' => 'Debe quedar al menos una sucursal activa: sin ella no se pueden crear ni editar usuarios.',
            ]);
        }

        $sucursale->fill($validated + ['active' => $activa]);
        $cambios = array_keys($sucursale->getDirty());
        $sucursale->save();

        if ($cambios !== []) {
            AuditLogger::log('branches.updated', $sucursale, ['campos' => $cambios], 'Editó una sucursal.');
        }

        return redirect()->route('sucursales.index')->with('success', "Sucursal {$sucursale->name} actualizada.");
    }

    public function destroy(Sucursal $sucursale)
    {
        $this->requireAnyPermission(['users.edit']);

        if ($sucursale->users()->exists()) {
            return redirect()->route('sucursales.index')->withErrors([
                'sucursal' => 'No puedes eliminar una sucursal que todavía tiene usuarios asignados.',
            ]);
        }

        if ($this->esLaUltimaActiva($sucursale)) {
            return redirect()->route('sucursales.index')->withErrors([
                'sucursal' => 'Debe quedar al menos una sucursal activa: sin ella no se pueden crear ni editar usuarios.',
            ]);
        }

        AuditLogger::log('branches.deleted', $sucursale, ['codigo' => $sucursale->code], 'Eliminó una sucursal.');

        $sucursale->delete();

        return redirect()->route('sucursales.index')->with('success', 'Sucursal eliminada.');
    }

    private function esLaUltimaActiva(Sucursal $sucursal): bool
    {
        return $sucursal->active && ! Sucursal::where('active', true)->whereKeyNot($sucursal->id)->exists();
    }

    /**
     * El código se deriva del nombre si no se escribe: "Sede Norte" pasa a "sede-norte".
     */
    private function normalizar(Request $request): void
    {
        $nombre = preg_replace('/\s+/u', ' ', trim((string) $request->input('name')));
        $codigo = trim((string) $request->input('code'));

        $request->merge([
            'name' => $nombre,
            'code' => Str::slug($codigo !== '' ? $codigo : $nombre),
            'address' => trim((string) $request->input('address')) ?: null,
        ]);
    }

    private function reglas($unico): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:50', 'alpha_dash', $unico],
            'address' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function mensajes(): array
    {
        return [
            'code.unique' => 'Ya existe una sucursal con ese código.',
        ];
    }

    private function atributos(): array
    {
        return [
            'name' => 'nombre',
            'code' => 'código',
            'address' => 'dirección',
        ];
    }
}
