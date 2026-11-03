<?php

namespace App\Http\Controllers;

use App\Models\Alquiler;
use App\Models\Cliente;
use App\Models\Pelicula;
use App\Models\Producto;
use App\Models\Sala;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->check(), 403);

        $query = trim((string) $request->input('q', ''));
        $results = [
            'clientes' => collect(),
            'peliculas' => collect(),
            'productos' => collect(),
            'servicios' => collect(),
            'ventas' => collect(),
            'salas' => collect(),
            'usuarios' => collect(),
        ];

        if (mb_strlen($query) >= 2) {
            if ($this->userCan('movies.view')) {
                $results['peliculas'] = Pelicula::query()
                    ->where('titulo', 'like', '%' . $query . '%')
                    ->orderBy('titulo')
                    ->limit(6)
                    ->get()
                    ->map(fn ($pelicula) => [
                        'title' => $pelicula->titulo,
                        'subtitle' => trim(($pelicula->categoria?->nombre ?? 'Sin categoria') . ' | ' . $pelicula->duracion_formato . ' | ' . $pelicula->formato),
                        'meta' => ucfirst((string) $pelicula->estado),
                        'badge' => $pelicula->mostrar_en_estrenos ? 'Estreno' : 'Catalogo',
                        'tone' => $pelicula->estado === 'disponible' ? 'success' : 'warning',
                        'url' => route('peliculas.show', $pelicula),
                        'icon' => 'fas fa-film',
                    ]);
            }

            if ($this->userCan('products.view')) {
                $results['productos'] = Producto::query()
                    ->where(function ($builder) use ($query) {
                        $builder->where('nombre', 'like', '%' . $query . '%')
                            ->orWhere('codigo_barras', 'like', '%' . $query . '%');
                    })
                    ->with('categoria')
                    ->orderBy('nombre')
                    ->limit(6)
                    ->get()
                    ->map(fn ($producto) => [
                        'title' => $producto->nombre,
                        'subtitle' => trim(($producto->categoria?->nombre ?? 'Sin categoria') . ' | Codigo: ' . ($producto->codigo_barras ?: 'Sin codigo')),
                        'meta' => 'Stock ' . $producto->stock . ' | S/ ' . number_format((float) $producto->precio, 2),
                        'badge' => ((int) $producto->stock <= 5) ? 'Stock bajo' : ucfirst((string) ($producto->estado ?: 'Activo')),
                        'tone' => ((int) $producto->stock <= 5) ? 'danger' : 'success',
                        'url' => route('productos.show', $producto),
                        'icon' => 'fas fa-box-open',
                    ]);
            }

            if ($this->userCan('clients.view')) {
                $results['clientes'] = Cliente::query()
                    ->where(function ($builder) use ($query) {
                        $builder->where('dni', 'like', '%' . $query . '%')
                            ->orWhere('nombre_completo', 'like', '%' . $query . '%')
                            ->orWhere('nombre', 'like', '%' . $query . '%')
                            ->orWhere('telefono', 'like', '%' . $query . '%');
                    })
                    ->withCount('alquileres')
                    ->orderBy('nombre_completo')
                    ->orderBy('nombre')
                    ->limit(6)
                    ->get()
                    ->map(function ($cliente) {
                        $displayName = $cliente->nombre_completo ?: $cliente->nombre ?: 'Cliente sin nombre';

                        return [
                            'title' => $displayName,
                            'subtitle' => 'DNI: ' . ($cliente->dni ?: 'No registrado') . ' | Telefono: ' . ($cliente->telefono ?: 'No registrado'),
                            'meta' => $cliente->alquileres_count . ' servicio' . ($cliente->alquileres_count === 1 ? '' : 's'),
                            'badge' => 'Cliente',
                            'tone' => 'info',
                            'url' => route('clientes.show', $cliente),
                            'icon' => 'fas fa-id-card',
                        ];
                    });
            }

            if ($this->userCan('services.view')) {
                $results['servicios'] = Alquiler::query()
                    ->with(['pelicula', 'sala'])
                    ->where(function ($builder) use ($query) {
                        $builder->where('cliente', 'like', '%' . $query . '%');
                        if (ctype_digit($query)) {
                            $builder->orWhere('id', (int) $query);
                        }
                    })
                    ->orderByDesc('id')
                    ->limit(6)
                    ->get()
                    ->map(fn ($alquiler) => [
                        'title' => 'Servicio #' . $alquiler->id . ' - ' . $alquiler->cliente,
                        'subtitle' => ($alquiler->pelicula->titulo ?? 'Sin pelicula') . ' | Sala: ' . ($alquiler->sala->nombre ?? 'Sin sala'),
                        'meta' => 'S/ ' . number_format((float) $alquiler->precio, 2),
                        'badge' => ucfirst((string) $alquiler->estado),
                        'tone' => $alquiler->estado === 'pagado' ? 'success' : 'warning',
                        'url' => route('alquileres.show', $alquiler),
                        'icon' => 'fas fa-handshake',
                    ]);
            }

            if ($this->userCan('sales.view')) {
                $results['ventas'] = Venta::query()
                    ->with('alquiler')
                    ->where(function ($builder) use ($query) {
                        if (ctype_digit($query)) {
                            $builder->where('id', (int) $query);
                        }
                        $builder->orWhereHas('alquiler', function ($subQuery) use ($query) {
                            $subQuery->where('cliente', 'like', '%' . $query . '%');
                        });
                    })
                    ->orderByDesc('id')
                    ->limit(6)
                    ->get()
                    ->map(fn ($venta) => [
                        'title' => 'Venta #' . $venta->id,
                        'subtitle' => 'Cliente: ' . ($venta->alquiler->cliente ?? 'Venta directa') . ' | Metodo: ' . ($venta->metodo_pago ?: 'No definido'),
                        'meta' => 'Total S/ ' . number_format((float) $venta->total, 2),
                        'badge' => ucfirst((string) $venta->estado),
                        'tone' => $venta->estado === 'pagado' ? 'success' : 'warning',
                        'url' => route('ventas.show', $venta),
                        'icon' => 'fas fa-cash-register',
                    ]);
            }

            if ($this->userCan('rooms.view')) {
                $results['salas'] = Sala::query()
                    ->where('nombre', 'like', '%' . $query . '%')
                    ->orWhere('tipo', 'like', '%' . $query . '%')
                    ->orderBy('nombre')
                    ->limit(6)
                    ->get()
                    ->map(fn ($sala) => [
                        'title' => $sala->nombre,
                        'subtitle' => 'Tipo: ' . ucfirst((string) $sala->tipo) . ' | Capacidad: ' . ($sala->capacidad ?: 'No definida'),
                        'meta' => ucfirst((string) $sala->estado),
                        'badge' => 'Sala',
                        'tone' => $sala->estado === 'disponible' ? 'success' : 'warning',
                        'url' => route('salas.edit', $sala),
                        'icon' => 'fas fa-door-open',
                    ]);
            }

            if ($this->userCan('users.edit')) {
                $results['usuarios'] = User::query()
                    ->where(function ($builder) use ($query) {
                        $builder->where('name', 'like', '%' . $query . '%')
                            ->orWhere('username', 'like', '%' . $query . '%')
                            ->orWhere('email', 'like', '%' . $query . '%');
                    })
                    ->with('roles')
                    ->orderBy('name')
                    ->limit(6)
                    ->get()
                    ->map(fn ($user) => [
                        'title' => $user->name,
                        'subtitle' => 'Usuario: ' . ($user->username ?: 'Sin username') . ' | ' . $user->email,
                        'meta' => $user->roles->pluck('name')->take(2)->implode(', ') ?: 'Sin rol',
                        'badge' => $user->active ?? true ? 'Activo' : 'Inactivo',
                        'tone' => $user->active ?? true ? 'success' : 'danger',
                        'url' => route('usuarios.edit', $user->id),
                        'icon' => 'fas fa-user',
                    ]);
            }
        }

        $counts = collect($results)->map->count();
        $topResults = collect($results)
            ->flatMap(fn ($items, $key) => $items->map(fn ($item) => array_merge($item, ['group' => $key])))
            ->take(5)
            ->values();

        return view('busqueda.index', [
            'query' => $query,
            'results' => $results,
            'counts' => $counts,
            'total' => $counts->sum(),
            'topResults' => $topResults,
        ]);
    }
}
