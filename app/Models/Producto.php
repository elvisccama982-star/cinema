<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    use HasFactory;

    protected $table = 'productos';

    protected $fillable = ['nombre', 'codigo_barras', 'precio', 'stock', 'estado', 'imagen', 'categoria_id', 'fecha_vencimiento'];


    /**
     * Relación muchos a muchos con alquileres
     */
    public function alquileres()
    {
        return $this->belongsToMany(Alquiler::class, 'alquiler_producto')
                    ->withPivot('cantidad')
                    ->withTimestamps();
    }

    /**
     * Relación muchos a muchos con cobros
     */
    public function cobros()
    {
        return $this->belongsToMany(Cobro::class, 'cobro_producto')
                    ->withPivot('cantidad')
                    ->withTimestamps();
    }

    /**
     * Relación uno a muchos con VentaDetalle
     */
    public function detallesVenta()
    {
        return $this->hasMany(VentaDetalle::class, 'producto_id');
    }

    public function movimientosStock()
    {
        return $this->hasMany(MovimientoStock::class, 'producto_id');
    }

    public function categoria()
{
    return $this->belongsTo(CategoriaProducto::class, 'categoria_id');
}
}
