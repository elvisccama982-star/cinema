<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    protected $fillable = [
        'dni',
        'nombre',
        'nombre_completo',
        'fecha_nacimiento',
        'fuente_dni',
        'email',
        'telefono',
    ];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
        ];
    }

    public function alquileres() {
        return $this->hasMany(Alquiler::class);
    }

    public function reservasClientes()
    {
        return $this->hasMany(ReservaCliente::class);
    }
}
