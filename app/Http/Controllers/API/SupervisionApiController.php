<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\SupervisionController;
use App\Models\Alquiler;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Panel de supervisión, alertas y responsables para la app, con los mismos cálculos que la web. */
class SupervisionApiController extends SupervisionController
{
    public function panelMovil(): JsonResponse
    {
        $d = $this->datosPanel();
        $iso = fn ($v) => $v ? Carbon::parse($v)->timezone('America/Lima')->toIso8601String() : null;

        return response()->json([
            'success' => true,
            'data' => [
                'ingresos_hoy' => (float) $d['ingresosHoy'],
                'cobros_hoy' => (int) $d['cobrosHoyCantidad'],
                'ventas_hoy' => (int) $d['ventasHoyCantidad'],
                'servicios_activos' => (int) $d['serviciosActivosCantidad'],
                'alertas_activas' => (int) $d['alertasActivas'],
                'cajas' => $d['cajasAbiertas']->map(fn ($c) => [
                    'id' => $c->caja->id,
                    'ticket' => $c->resumen['ticket_codigo'] ?? null,
                    'responsable' => $c->caja->usuarioApertura->name ?? 'Usuario',
                    'desde' => $iso($c->caja->fecha_apertura),
                    'duracion' => $c->duracion,
                    'extendida' => (bool) $c->extendida,
                    'ingresos' => (float) $c->resumen['total_ingresos'],
                    'esperado_efectivo' => (float) $c->resumen['saldo_esperado_efectivo'],
                ])->values(),
                'servicios' => $d['serviciosActivos']->map(fn (Alquiler $a) => [
                    'id' => $a->id,
                    'cliente' => $a->cliente,
                    'pelicula' => $a->pelicula?->titulo,
                    'sala' => $a->sala?->nombre,
                    'hora_entrada' => substr((string) $a->hora_entrada, 0, 5),
                    'hora_salida' => substr((string) $a->hora_salida, 0, 5),
                    'precio' => (float) $a->precio,
                    'registrado_por' => $a->registradoPor?->name,
                ])->values(),
                'destacadas' => collect($d['alertasDestacadas'])->map(fn ($a) => collect($a)->except(['icono', 'ancla'])->all())->values(),
                'actividad' => $d['actividadReciente']->map(fn ($log) => [
                    'accion' => $log->action,
                    'descripcion' => $log->description,
                    'actor' => $log->actor?->name ?? 'Sistema',
                    'objeto' => $log->subject_label,
                    'fecha' => $iso($log->created_at),
                ])->values(),
            ],
        ]);
    }

    public function alertasMovil(): JsonResponse
    {
        $a = $this->buildOperationalAlerts();
        $iso = fn ($v) => $v ? Carbon::parse($v)->timezone('America/Lima')->toIso8601String() : null;
        $producto = fn ($p) => [
            'id' => $p->id,
            'nombre' => $p->nombre,
            'stock' => (int) $p->stock,
            'categoria' => $p->categoria?->nombre,
            'vence' => $p->fecha_vencimiento ? Carbon::parse($p->fecha_vencimiento)->toDateString() : null,
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'resumen' => $this->buildAlertSummary($a),
                'limites' => [
                    'stock' => self::LOW_STOCK_THRESHOLD,
                    'dias_vencimiento' => self::EXPIRY_SOON_DAYS,
                    'horas_caja' => self::CASH_OPEN_HOURS_THRESHOLD,
                ],
                'vencidos' => $a['productos_vencidos']->map($producto)->values(),
                'por_vencer' => $a['productos_por_vencer']->map($producto)->values(),
                'stock_bajo' => $a['productos_stock_bajo']->map($producto)->values(),
                'cajas_extensas' => $a['cajas_extensas']->map(fn ($c) => [
                    'id' => $c->ticket, 'responsable' => $c->usuario, 'desde' => $iso($c->desde), 'duracion' => $c->duracion, 'monto_apertura' => $c->monto_apertura,
                ])->values(),
                'permisos_altos' => $a['usuarios_permisos_altos']->map(fn ($u) => [
                    'id' => $u->id, 'nombre' => $u->name, 'roles' => $u->roles, 'permisos' => $u->permissions_count, 'motivos' => $u->motivos,
                ])->values(),
                'inactivos' => $a['usuarios_inactivos']->map(fn ($u) => [
                    'id' => $u->id, 'nombre' => $u->name, 'ultimo_ingreso' => $iso($u->last_login_at), 'dias' => $u->dias_sin_ingresar,
                ])->values(),
            ],
        ]);
    }

    public function responsablesMovil(Request $request): JsonResponse
    {
        $d = $this->resolveResponsablesPayload($request);
        $fila = fn ($f) => collect((array) $f->getAttributes())->map(fn ($v) => is_numeric($v) && ! is_string($v) ? $v + 0 : $v)->all();
        $numeros = fn ($f, array $campos) => collect($campos)->mapWithKeys(fn ($c) => [$c => (float) ($f->{$c} ?? 0)])->all();

        return response()->json([
            'success' => true,
            'data' => [
                'desde' => $d['filtros']['desde']?->toDateString(),
                'hasta' => $d['filtros']['hasta']?->toDateString(),
                'resumen' => $d['resumen'],
                'usuarios' => $d['usuarios']->map(fn ($u) => ['id' => $u->id, 'nombre' => $u->name])->values(),
                'cobros' => $d['cobrosPorResponsable']->map(fn ($f) => ['user_id' => $f->user_id, 'responsable' => $f->responsable] + $numeros($f, ['cantidad_cobros', 'total_cobrado', 'vuelto_entregado']))->values(),
                'ventas' => $d['ventasPorResponsable']->map(fn ($f) => ['user_id' => $f->user_id, 'responsable' => $f->responsable] + $numeros($f, ['cantidad_ventas', 'total_vendido', 'total_pagado', 'pendientes']))->values(),
                'servicios' => $d['serviciosPorResponsable']->map(fn ($f) => ['user_id' => $f->user_id, 'responsable' => $f->responsable] + $numeros($f, ['cantidad_servicios', 'total_servicios', 'servicios_pagados', 'servicios_cortesia', 'servicios_cancelados']))->values(),
                'cajas' => $d['cajaPorResponsable']->map(fn ($f) => ['user_id' => $f->responsable_id, 'responsable' => $f->responsable] + $numeros($f, ['aperturas', 'cierres', 'monto_apertura', 'total_ingresos', 'diferencia_total']))->values(),
            ],
        ]);
    }
}
