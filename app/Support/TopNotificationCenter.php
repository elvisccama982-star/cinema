<?php

namespace App\Support;

use App\Http\Controllers\SupervisionController;
use App\Models\Alquiler;
use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\PromotionCode;
use App\Models\User;
use App\Models\Venta;
use App\Models\YapeRecibido;

/**
 * Avisos de la campana. Cada persona solo ve lo que su rol le permite atender,
 * y lo más urgente aparece primero.
 */
class TopNotificationCenter
{
    public static function build($user): array
    {
        if (! $user) {
            return ['items' => collect(), 'count' => 0, 'urgente' => false];
        }

        $items = collect(array_filter([
            self::yapesRecibidos($user),
            self::serviciosExcedidos($user),
            self::productosVencidos($user),
            self::cajasExtendidas($user),
            self::usuariosBloqueados($user),
            self::stockBajo($user),
            self::productosPorVencer($user),
            self::ventasPorCobrar($user),
            self::promocionesPorVencer($user),
            self::cumpleanos($user),
        ]));

        return [
            'items' => $items->values(),
            'count' => (int) $items->sum('count'),
            'urgente' => $items->contains('tone', 'danger'),
        ];
    }

    private static function aviso(int $cantidad, string $titulo, string $mensaje, string $icono, string $tono, string $url): ?array
    {
        if ($cantidad <= 0) {
            return null;
        }

        return [
            'title' => $titulo,
            'message' => $mensaje,
            'icon' => $icono,
            'tone' => $tono,
            'url' => $url,
            'count' => $cantidad,
        ];
    }

    /** Quien no ve Supervisión llega a la pantalla que sí puede abrir. */
    private static function destinoProductos($user): string
    {
        return $user->can('supervision.view') ? route('supervision.alertas') : route('productos.index');
    }

    private static function puedeVerProductos($user): bool
    {
        return $user->canAny(['products.view', 'supervision.view']);
    }

    /** Pagos que llegaron al celular de caja y nadie ha marcado como revisados. */
    private static function yapesRecibidos($user): ?array
    {
        if (! $user->can('cash.view')) {
            return null;
        }

        $pendientes = YapeRecibido::sinRevisar();
        $cantidad = (clone $pendientes)->count();
        if ($cantidad === 0) {
            return null;
        }

        $ultimo = (clone $pendientes)->latest('recibido_en')->first();
        $dinero = fn ($monto) => 'S/ ' . number_format((float) $monto, 2);
        $detalle = $dinero($ultimo->monto) . ' de ' . $ultimo->remitente . ' · ' . $ultimo->recibido_en->format('h:i A');
        $mensaje = $cantidad === 1
            ? $detalle
            : $cantidad . ' pagos por ' . $dinero((clone $pendientes)->sum('monto')) . '. Último: ' . $detalle;

        return self::aviso($cantidad, $cantidad === 1 ? 'Yape recibido' : 'Yapes recibidos', $mensaje, 'fas fa-mobile-alt', 'success', route('yapes.index'));
    }

    private static function serviciosExcedidos($user): ?array
    {
        if (! $user->can('services.view')) {
            return null;
        }

        $ahora = now('America/Lima');
        $cantidad = Alquiler::enCurso()->get()
            ->filter(fn (Alquiler $servicio) => SalasEnVivo::fase($servicio, $ahora) === 'excedida')
            ->count();

        return self::aviso($cantidad, 'Tiempo cumplido', $cantidad === 1 ? '1 servicio ya terminó su horario y sigue sin cobrar.' : $cantidad . ' servicios ya terminaron su horario y siguen sin cobrar.', 'fas fa-hourglass-end', 'danger', route('alquileres.index', ['estado' => 'pendiente']));
    }

    private static function productosVencidos($user): ?array
    {
        if (! self::puedeVerProductos($user)) {
            return null;
        }

        $cantidad = Producto::whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '<', now('America/Lima')->toDateString())
            ->count();

        return self::aviso($cantidad, 'Productos vencidos', $cantidad === 1 ? '1 producto está vencido: retíralo de la venta.' : $cantidad . ' productos están vencidos: retíralos de la venta.', 'fas fa-ban', 'danger', self::destinoProductos($user));
    }

    private static function cajasExtendidas($user): ?array
    {
        if (! $user->canAny(['cash.view', 'supervision.view'])) {
            return null;
        }

        // Se revisan todas: mirar solo la última dejaba fuera a la que lleva más tiempo abierta
        $cantidad = Caja::abierta()
            ->where('fecha_apertura', '<=', now('America/Lima')->subHours(SupervisionController::CASH_OPEN_HOURS_THRESHOLD)->toDateTimeString())
            ->count();

        $url = $user->can('supervision.view') ? route('supervision.alertas') : route('caja.reporte-diario');

        return self::aviso($cantidad, 'Caja abierta demasiado tiempo', ($cantidad === 1 ? '1 caja lleva' : $cantidad . ' cajas llevan') . ' más de ' . SupervisionController::CASH_OPEN_HOURS_THRESHOLD . ' horas abierta.', 'fas fa-cash-register', 'danger', $url);
    }

    private static function usuariosBloqueados($user): ?array
    {
        if (! $user->can('users.view')) {
            return null;
        }

        $cantidad = User::bloqueados()->count();

        return self::aviso($cantidad, 'Usuarios bloqueados', $cantidad === 1 ? '1 cuenta necesita desbloqueo.' : $cantidad . ' cuentas necesitan desbloqueo.', 'fas fa-user-lock', 'warning', route('usuarios.index', ['security' => 'locked']));
    }

    private static function stockBajo($user): ?array
    {
        if (! self::puedeVerProductos($user)) {
            return null;
        }

        $cantidad = Producto::where('stock', '<', SupervisionController::LOW_STOCK_THRESHOLD)->count();

        return self::aviso($cantidad, 'Stock bajo', $cantidad === 1 ? '1 producto necesita reposición.' : $cantidad . ' productos necesitan reposición.', 'fas fa-box-open', 'warning', self::destinoProductos($user));
    }

    private static function productosPorVencer($user): ?array
    {
        if (! self::puedeVerProductos($user)) {
            return null;
        }

        $hoy = now('America/Lima');
        $cantidad = Producto::whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '>=', $hoy->toDateString())
            ->whereDate('fecha_vencimiento', '<=', $hoy->copy()->addDays(SupervisionController::EXPIRY_SOON_DAYS)->toDateString())
            ->count();

        return self::aviso($cantidad, 'Productos por vencer', ($cantidad === 1 ? '1 producto vence' : $cantidad . ' productos vencen') . ' en los próximos ' . SupervisionController::EXPIRY_SOON_DAYS . ' días.', 'fas fa-calendar-times', 'warning', self::destinoProductos($user));
    }

    private static function ventasPorCobrar($user): ?array
    {
        if (! $user->can('sales.view')) {
            return null;
        }

        // Las de un servicio en sala no cuentan: se cobran junto con él
        $cantidad = Venta::where('estado', 'pendiente')
            ->whereDoesntHave('alquiler', fn ($q) => $q->enCurso())
            ->count();

        return self::aviso($cantidad, 'Ventas por cobrar', $cantidad === 1 ? '1 venta sigue pendiente de cobro.' : $cantidad . ' ventas siguen pendientes de cobro.', 'fas fa-receipt', 'warning', route('ventas.index', ['estado' => 'pendiente', 'rango' => 'todo']));
    }

    private static function promocionesPorVencer($user): ?array
    {
        if (! $user->canAny(['promotions.view', 'promotions.apply'])) {
            return null;
        }

        $ahora = now('America/Lima');
        $cantidad = PromotionCode::where('active', true)
            ->whereNotNull('ends_at')
            ->whereBetween('ends_at', [$ahora, $ahora->copy()->addDays(5)])
            ->count();

        return self::aviso($cantidad, 'Promociones por vencer', ($cantidad === 1 ? '1 código termina' : $cantidad . ' códigos terminan') . ' en los próximos 5 días.', 'fas fa-ticket-alt', 'info', route('promotions.index'));
    }

    private static function cumpleanos($user): ?array
    {
        if (! $user->can('clients.view')) {
            return null;
        }

        $ahora = now('America/Lima');
        $cantidad = Cliente::whereMonth('fecha_nacimiento', $ahora->month)
            ->whereDay('fecha_nacimiento', $ahora->day)
            ->count();

        return self::aviso($cantidad, 'Cumpleaños de hoy', $cantidad === 1 ? '1 cliente cumple años hoy.' : $cantidad . ' clientes cumplen años hoy.', 'fas fa-birthday-cake', 'info', route('clientes.index', ['cumple' => 'hoy']));
    }
}
