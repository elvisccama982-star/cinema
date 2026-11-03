<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Venta;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IngresoApiController extends Controller
{
    public function peliculas(Request $request)
    {
        if ($request->filled('desde') && $request->filled('hasta')) {
            $desde = Carbon::parse($request->input('desde'))->startOfDay();
            $hasta = Carbon::parse($request->input('hasta'))->endOfDay();

            // Los ingresos de servicios se reportan en la fecha del servicio.
            // fecha_cobro queda reservada para caja y trazabilidad del pago.
            $rows = DB::table('cobros')
                ->join('alquileres', 'cobros.alquiler_id', '=', 'alquileres.id')
                ->selectRaw('DATE(alquileres.created_at) as fecha, COALESCE(SUM(alquileres.precio), 0) as total')
                ->whereBetween('alquileres.created_at', [$desde->toDateTimeString(), $hasta->toDateTimeString()])
                ->groupBy('fecha')
                ->orderBy('fecha')
                ->get();

            return response()->json([
                'success' => true,
                'tipo' => 'peliculas',
                'desde' => $desde->toDateString(),
                'hasta' => $hasta->toDateString(),
                'total_periodo' => (float) $rows->sum('total'),
                'data' => $rows,
            ]);
        }

        $fecha = Carbon::parse($request->input('fecha', now()->toDateString()));
        $total = DB::table('cobros')
            ->join('alquileres', 'cobros.alquiler_id', '=', 'alquileres.id')
            ->whereDate('alquileres.created_at', $fecha)
            ->sum('alquileres.precio');

        return response()->json([
            'success' => true,
            'tipo' => 'peliculas',
            'fecha' => $fecha->toDateString(),
            'total' => (float) $total,
        ]);
    }

    public function productos(Request $request)
    {
        if ($request->filled('desde') && $request->filled('hasta')) {
            $desde = Carbon::parse($request->input('desde'))->startOfDay();
            $hasta = Carbon::parse($request->input('hasta'))->endOfDay();

            $rows = Venta::query()
                ->selectRaw('DATE(created_at) as fecha, COALESCE(SUM(total), 0) as total')
                ->where('estado', 'pagado')
                ->whereBetween('created_at', [$desde->toDateTimeString(), $hasta->toDateTimeString()])
                ->groupBy('fecha')
                ->orderBy('fecha')
                ->get();

            return response()->json([
                'success' => true,
                'tipo' => 'productos',
                'desde' => $desde->toDateString(),
                'hasta' => $hasta->toDateString(),
                'total_periodo' => (float) $rows->sum('total'),
                'data' => $rows,
            ]);
        }

        $fecha = Carbon::parse($request->input('fecha', now()->toDateString()));
        $total = Venta::where('estado', 'pagado')
            ->whereDate('created_at', $fecha)
            ->sum('total');

        return response()->json([
            'success' => true,
            'tipo' => 'productos',
            'fecha' => $fecha->toDateString(),
            'total' => (float) $total,
        ]);
    }
}
