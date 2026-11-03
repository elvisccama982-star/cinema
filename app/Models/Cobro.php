<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cobro extends Model
{
    use HasFactory;

    protected $fillable = [
        'alquiler_id',
        'monto',
        'vuelto',
        'fecha_cobro',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'vuelto' => 'decimal:2',
            'fecha_cobro' => 'datetime',
        ];
    }

    public function alquiler()
    {
        return $this->belongsTo(Alquiler::class, 'alquiler_id');
    }

    public function productos()
    {
        return $this->belongsToMany(Producto::class, 'cobro_producto')->withPivot('cantidad');
    }

    public function registradoPor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
