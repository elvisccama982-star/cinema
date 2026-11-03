<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pelicula extends Model
{
    use HasFactory;

    protected $fillable = [
        'titulo',
        'duracion',
        'formato',
        'categoria_id',
        'estado',
        'mostrar_en_estrenos',
        'imagen_estreno',
        'orden_estreno',
        'sinopsis',
    ];

    protected $casts = [
        'mostrar_en_estrenos' => 'boolean',
        'orden_estreno' => 'integer',
    ];

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function alquileres()
    {
        return $this->hasMany(Alquiler::class, 'pelicula_id');
    }

    public function alquilerActivo()
    {
        return $this->hasOne(Alquiler::class, 'pelicula_id')
            ->where('estado', 'pendiente') // pagados y cancelados ya no ocupan la película
            ->latestOfMany();
    }

    public function getDuracionFormatoAttribute(): string
    {
        $duracion = max(0, (int) ($this->duracion ?? 0));

        return floor($duracion / 60) . 'h ' . ($duracion % 60) . 'min';
    }

    public function getImagenEstrenoUrlAttribute(): ?string
    {
        if (! $this->imagen_estreno) {
            return null;
        }

        // En algunos entornos `public/storage` es una carpeta real y no el
        // enlace de Laravel; usa el endpoint de medios como respaldo para
        // servir los archivos que sí existen en storage/app/public.
        if (is_file(public_path('storage/' . $this->imagen_estreno))) {
            return asset('storage/' . $this->imagen_estreno);
        }

        return route('media.file', ['path' => ltrim($this->imagen_estreno, '/')]);
    }

    public function getEstadoOperativoAttribute(): string
    {
        $tieneAlquilerActivo = $this->relationLoaded('alquilerActivo')
            ? (bool) $this->alquilerActivo
            : $this->alquilerActivo()->exists();

        if ($tieneAlquilerActivo) {
            return 'alquilada';
        }

        if ($this->mostrar_en_estrenos) {
            return 'proxima_a_estrenar';
        }

        return 'disponible';
    }

    public function getEstadoOperativoLabelAttribute(): string
    {
        return match ($this->estado_operativo) {
            'alquilada' => 'Alquilada',
            'proxima_a_estrenar' => 'Próxima a estrenar',
            default => 'Disponible',
        };
    }

    public function getEstadoOperativoClassAttribute(): string
    {
        return match ($this->estado_operativo) {
            'alquilada' => 'status-alquilada',
            'proxima_a_estrenar' => 'status-proxima',
            default => 'status-disponible',
        };
    }
}
