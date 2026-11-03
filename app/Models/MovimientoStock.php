<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MovimientoStock extends Model
{
    use HasFactory;

    protected $table = 'movimientos_stock';

    protected $fillable = [
        'producto_id',
        'user_id',
        'producto_nombre',
        'tipo',
        'origen',
        'cantidad',
        'stock_anterior',
        'stock_nuevo',
        'motivo',
        'detalle',
        'referencia_tipo',
        'referencia_id',
    ];

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getTipoLegibleAttribute(): string
    {
        return match ($this->tipo) {
            'saldo_inicial' => 'Saldo inicial',
            'entrada_inicial' => 'Entrada inicial',
            'entrada_manual' => 'Entrada manual',
            'salida_venta' => 'Salida por venta',
            'salida_manual' => 'Salida manual',
            'ajuste_manual' => 'Ajuste manual',
            'ajuste_edicion' => 'Ajuste desde edición',
            default => ucfirst(str_replace('_', ' ', $this->tipo)),
        };
    }
}
