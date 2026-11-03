<?php

namespace App\Support;

use App\Models\Alquiler;
use App\Models\Caja;
use App\Models\Cobro;
use App\Models\Venta;
use Carbon\CarbonInterface;

class TicketCode
{
    public static function forVenta(Venta $venta): string
    {
        return self::format('VEN', $venta->id, $venta->created_at);
    }

    public static function forAlquiler(Alquiler $alquiler): string
    {
        return self::format('SER', $alquiler->id, $alquiler->created_at);
    }

    public static function forCaja(Caja $caja): string
    {
        return self::format('CAJ', $caja->id, $caja->fecha_apertura ?: $caja->created_at);
    }

    public static function forCobro(Cobro $cobro): string
    {
        return self::format('COB', $cobro->id, $cobro->fecha_cobro ?: $cobro->created_at);
    }

    private static function format(string $prefix, int $id, $date = null): string
    {
        $stamp = $date instanceof CarbonInterface
            ? $date->copy()->timezone('America/Lima')->format('Ymd')
            : now('America/Lima')->format('Ymd');

        return $prefix . '-' . $stamp . '-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }
}
