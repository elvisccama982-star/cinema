<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CategoriaProducto extends Model
{
    protected $table = 'categoria_productos'; // Asegura el nombre correcto de la tabla

    protected $fillable = ['nombre']; // Campos que se pueden asignar en masa

    // Relación con productos (opcional, si la usas)
    public function productos()
    {
        return $this->hasMany(Producto::class, 'categoria_id');
    }
}
