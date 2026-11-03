<?php

namespace App\Support;

use App\Models\MovimientoStock;
use App\Models\Producto;

class MovimientoStockLogger
{
    public static function registrar(Producto $producto, array $data): MovimientoStock
    {
        $stockAnterior = (int) ($data['stock_anterior'] ?? $producto->stock);
        $stockNuevo = (int) ($data['stock_nuevo'] ?? $producto->stock);

        return MovimientoStock::create([
            'producto_id' => $producto->id,
            'user_id' => $data['user_id'] ?? auth()->id(),
            'producto_nombre' => $data['producto_nombre'] ?? $producto->nombre,
            'tipo' => $data['tipo'] ?? 'ajuste_manual',
            'origen' => $data['origen'] ?? 'sistema',
            'cantidad' => array_key_exists('cantidad', $data) ? (int) $data['cantidad'] : $stockNuevo - $stockAnterior,
            'stock_anterior' => $stockAnterior,
            'stock_nuevo' => $stockNuevo,
            'motivo' => $data['motivo'] ?? null,
            'detalle' => $data['detalle'] ?? null,
            'referencia_tipo' => $data['referencia_tipo'] ?? null,
            'referencia_id' => $data['referencia_id'] ?? null,
        ]);
    }
}
