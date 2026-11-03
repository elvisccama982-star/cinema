<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Venta extends Model
{
    use HasFactory;

    protected $table = 'ventas';

    protected $fillable = [
        'alquiler_id',
        'promotion_code_id',
        'monto_pagado',
        'vuelto',
        'total',
        'total_original',
        'descuento_monto',
        'descuento_codigo',
        'metodo_pago',
        'user_id',
        'charged_by',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'monto_pagado' => 'decimal:2',
            'vuelto' => 'decimal:2',
            'total' => 'decimal:2',
            'total_original' => 'decimal:2',
            'descuento_monto' => 'decimal:2',
        ];
    }

    public function detalles()
    {
        return $this->hasMany(VentaDetalle::class, 'venta_id');
    }

    public function alquiler()
    {
        return $this->belongsTo(Alquiler::class);
    }

    public function promotionCode()
    {
        return $this->belongsTo(PromotionCode::class, 'promotion_code_id');
    }

    public function registradoPor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cobradoPor()
    {
        return $this->belongsTo(User::class, 'charged_by');
    }
}
