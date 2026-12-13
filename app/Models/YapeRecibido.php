<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class YapeRecibido extends Model
{
    /** Un Yape sin enlazar sirve para un cobro solo si llegó en estos últimos minutos. */
    public const MINUTOS_PARA_COBRO = 20;

    protected $table = 'yapes_recibidos';

    protected $fillable = [
        'monto', 'remitente', 'codigo_seguridad', 'texto', 'recibido_en', 'huella',
        'user_id', 'equipo', 'revisado_en', 'revisado_por',
        'alquiler_id', 'venta_id', 'enlazado_en', 'enlazado_por',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
        'recibido_en' => 'datetime',
        'revisado_en' => 'datetime',
        'enlazado_en' => 'datetime',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }

    /** El cajero que registró el cobro con este Yape. */
    public function enlazador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enlazado_por');
    }

    public function alquiler(): BelongsTo
    {
        return $this->belongsTo(Alquiler::class, 'alquiler_id');
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }

    public function scopeSinRevisar(Builder $query): Builder
    {
        return $query->whereNull('revisado_en');
    }

    public function scopeSinEnlazar(Builder $query): Builder
    {
        return $query->whereNull('enlazado_en');
    }

    /** Nombre de quien yapeó, sin el 'Yape!' que algunos celulares anteponen. */
    public function nombre(): string
    {
        return trim(preg_replace('/^yape(?:!|\s*[:\-])\s*/iu', '', (string) $this->remitente)) ?: (string) $this->remitente;
    }

    public function estaEnlazado(): bool
    {
        return $this->enlazado_en !== null;
    }

    /** El Yape más antiguo sin usar con ese monto exacto: el que se está esperando en caja. */
    public static function paraCobro(float $monto): ?self
    {
        return static::sinEnlazar()
            ->where('monto', round($monto, 2))
            ->where('recibido_en', '>=', now('America/Lima')->subMinutes(self::MINUTOS_PARA_COBRO)->toDateTimeString())
            ->orderBy('recibido_en')
            ->orderBy('id')
            ->first();
    }

    public function datosEspera(): array
    {
        return [
            'id' => $this->id,
            'monto' => (float) $this->monto,
            'monto_texto' => 'S/ ' . number_format((float) $this->monto, 2),
            'remitente' => $this->nombre(),
            'codigo' => $this->codigo_seguridad,
            'hora' => $this->recibido_en?->format('h:i A'),
        ];
    }

    /**
     * Reserva el Yape para un cobro dentro de la transacción en curso.
     * Devuelve un mensaje de error si ya se usó o el monto no coincide.
     */
    public static function reservar(int $id, float $total): self|string
    {
        $yape = static::whereKey($id)->lockForUpdate()->first();
        if (! $yape) {
            return 'No se encontró ese Yape.';
        }
        if ($yape->estaEnlazado()) {
            return 'Ese Yape ya se usó para otro cobro.';
        }
        if (abs((float) $yape->monto - round($total, 2)) > 0.004) {
            return 'El Yape es de S/ ' . number_format((float) $yape->monto, 2) . ' y el total es S/ ' . number_format($total, 2) . '.';
        }

        return $yape;
    }

    public function enlazar(?int $alquilerId, ?int $ventaId): void
    {
        $ahora = now('America/Lima');
        $this->forceFill([
            'alquiler_id' => $alquilerId,
            'venta_id' => $ventaId,
            'enlazado_en' => $ahora,
            'enlazado_por' => auth()->id(),
            // Ya quedó validado en caja: no hace falta que salga en la campana
            'revisado_en' => $this->revisado_en ?? $ahora,
            'revisado_por' => $this->revisado_por ?? auth()->id(),
        ])->save();
    }
}
