<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alquiler extends Model
{
    use HasFactory;

    // Tabla asociada
    protected $table = 'alquileres';

    // Campos que se pueden asignar masivamente
    protected $fillable = [
        'pelicula_id',
        'sala_id',
        'cliente_id',
        'promotion_code_id',
        'cliente',
        'hora_entrada',
        'hora_salida',
        'precio',
        'precio_original',
        'descuento_monto',
        'descuento_codigo',
        'metodo_pago',
        'estado',
        'user_id',
        'is_cumple', // ðŸŽ‚ nuevo campo para marcar alquiler gratuito por cumpleaños
        'is_loyalty_reward',
    ];

    // Casts automáticos
    protected $casts = [
        'is_cumple' => 'boolean', // convierte 1/0 en true/false
        'is_loyalty_reward' => 'boolean',
        'hora_entrada' => 'string',
        'hora_salida' => 'string',
        'precio' => 'decimal:2',
        'precio_original' => 'decimal:2',
        'descuento_monto' => 'decimal:2',
    ];

    // ðŸ”¹ Relación con la película
    public function pelicula()
    {
        return $this->belongsTo(Pelicula::class, 'pelicula_id', 'id');
    }

    // ðŸ”¹ Relación con la sala
    public function sala()
    {
        return $this->belongsTo(Sala::class, 'sala_id', 'id');
    }

    // ðŸ”¹ Relación con cliente
    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function clienteRegistro()
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function promotionCode()
    {
        return $this->belongsTo(PromotionCode::class, 'promotion_code_id');
    }

    // ðŸ”¹ Relación con productos
    public function productos()
    {
        return $this->belongsToMany(Producto::class, 'alquiler_producto')->withPivot('cantidad');
    }

    public function cobros()
    {
        return $this->hasMany(Cobro::class, 'alquiler_id');
    }

    public function ventas()
    {
        return $this->hasMany(Venta::class, 'alquiler_id');
    }

    public function registradoPor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Productos consumidos en el servicio. Hoy se registran como ventas ligadas al alquiler
     * (venta_detalles); la tabla alquiler_producto solo tiene datos antiguos y se usa de respaldo.
     * Devuelve filas ['nombre', 'cantidad', 'subtotal'].
     */
    public function consumoProductos(): \Illuminate\Support\Collection
    {
        $ventas = $this->relationLoaded('ventas') ? $this->ventas : $this->ventas()->with('detalles.producto')->get();

        $items = $ventas
            ->reject(fn ($venta) => strtolower((string) $venta->estado) === 'cancelado')
            ->flatMap(fn ($venta) => $venta->detalles->map(fn ($detalle) => [
                'nombre' => $detalle->producto->nombre ?? $detalle->nombre_producto ?? 'Producto',
                'cantidad' => (float) ($detalle->cantidad ?? 0),
                'subtotal' => (float) ($detalle->subtotal ?? ((float) $detalle->cantidad * (float) $detalle->precio_unitario)),
            ]));

        if ($items->isEmpty()) {
            $productos = $this->relationLoaded('productos') ? $this->productos : $this->productos()->get();
            $items = $productos->map(fn ($producto) => [
                'nombre' => $producto->nombre,
                'cantidad' => (float) ($producto->pivot->cantidad ?? 1),
                'subtotal' => (float) ($producto->pivot->cantidad ?? 1) * (float) ($producto->precio ?? 0),
            ]);
        }

        return $items->values();
    }

    /** Servicios que siguen usando su sala y su película: los pagados y cancelados ya terminaron. */
    public function scopeEnCurso($query)
    {
        return $query->where('estado', 'pendiente');
    }

    /**
     * Inicio y fin reales: en la base solo se guardan las horas.
     *
     * @return array{0: \Carbon\Carbon, 1: \Carbon\Carbon}
     */
    public function horario(): array
    {
        $tz = 'America/Lima';
        $creado = $this->created_at ? $this->created_at->copy()->timezone($tz) : now($tz);
        $entrada = \Carbon\Carbon::parse($creado->format('Y-m-d') . ' ' . $this->hora_entrada, $tz);
        $salida = \Carbon\Carbon::parse($creado->format('Y-m-d') . ' ' . $this->hora_salida, $tz);

        if ($salida->lte($entrada)) {
            $salida->addDay(); // función que cruza la medianoche
        }

        // Registrado a las 23:50 para las 00:10: ese horario es del día siguiente
        if ($entrada->copy()->addHours(12)->lt($creado)) {
            $entrada->addDay();
            $salida->addDay();
        }

        return [$entrada, $salida];
    }

    /** Se pueden cargar productos mientras está en sala y hasta 7 días después de pagado. */
    public function admiteConsumo(): bool
    {
        return $this->estado === 'pendiente'
            || ($this->estado === 'pagado' && $this->created_at?->gte(now()->subDays(7)));
    }

    public function tieneConsumoPendiente(): bool
    {
        return $this->ventas()->where('estado', 'pendiente')->exists();
    }

    // ðŸ”¹ Accesor opcional (por estética)
    public function getCumpleStatusAttribute()
    {
        return $this->is_cumple ? 'ðŸŽ‚ Sí' : 'No';
    }
}
