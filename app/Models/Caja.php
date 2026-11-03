<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Caja extends Model
{
    use HasFactory;

    protected $table = 'cajas';

    protected $fillable = [
        'user_id',
        'closed_by',
        'monto_apertura',
        'monto_cierre',
        'arqueo_total',
        'arqueo_detalle',
        'total_cobros',
        'total_ventas',
        'total_ingresos',
        'ingresos_efectivo',
        'ingresos_yape',
        'ingresos_otros',
        'ingresos_sin_metodo',
        'diferencia',
        'saldo_esperado_efectivo',
        'fecha_apertura',
        'fecha_cierre',
        'estado',
        'observacion_apertura',
        'observacion_cierre',
    ];

    protected function casts(): array
    {
        return [
            'monto_apertura' => 'decimal:2',
            'monto_cierre' => 'decimal:2',
            'arqueo_total' => 'decimal:2',
            'arqueo_detalle' => 'array',
            'total_cobros' => 'decimal:2',
            'total_ventas' => 'decimal:2',
            'total_ingresos' => 'decimal:2',
            'ingresos_efectivo' => 'decimal:2',
            'ingresos_yape' => 'decimal:2',
            'ingresos_otros' => 'decimal:2',
            'ingresos_sin_metodo' => 'decimal:2',
            'diferencia' => 'decimal:2',
            'saldo_esperado_efectivo' => 'decimal:2',
            'fecha_apertura' => 'datetime',
            'fecha_cierre' => 'datetime',
        ];
    }

    public function usuarioApertura()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function usuarioCierre()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function scopeAbierta($query)
    {
        return $query->where('estado', 'abierta');
    }

    public function scopeAbiertaParaUsuario($query, ?int $userId = null)
    {
        $userId = $userId ?? auth()->id();

        if (! $userId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->abierta()->where('user_id', $userId);
    }
}
