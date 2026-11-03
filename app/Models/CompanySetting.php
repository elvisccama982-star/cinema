<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class CompanySetting extends Model
{
    protected $fillable = [
        'company_name',
        'trade_name',
        'ruc',
        'phone',
        'email',
        'website',
        'address',
        'footer_note',
        'logo_path',
        'primary_color',
    ];

    public static function current(): self
    {
        if (! Schema::hasTable('company_settings')) {
            return new self([
                'company_name' => config('app.name', 'Cinema'),
                'trade_name' => config('app.name', 'Cinema'),
                'primary_color' => '#16a34a',
                'footer_note' => 'Documento generado automáticamente por el sistema.',
            ]);
        }

        return Cache::rememberForever('company_settings.current', static function () {
            return static::query()->firstOrCreate(
                ['id' => 1],
                [
                    'company_name' => config('app.name', 'Cinema'),
                    'trade_name' => config('app.name', 'Cinema'),
                    'primary_color' => '#16a34a',
                    'footer_note' => 'Documento generado automáticamente por el sistema.',
                ]
            );
        });
    }

    public function clearCache(): void
    {
        Cache::forget('company_settings.current');
    }

    public function getDisplayNameAttribute(): string
    {
        // "Laravel" es el nombre por defecto del framework: no debe llegar a los tickets de los clientes
        foreach ([$this->trade_name, $this->company_name] as $nombre) {
            if (filled($nombre) && trim((string) $nombre) !== 'Laravel') {
                return trim((string) $nombre);
            }
        }

        return 'CineEstación';
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (! filled($this->logo_path)) {
            return null;
        }

        return asset('storage/' . ltrim((string) $this->logo_path, '/'));
    }

    /**
     * Medidas del logo en los PDF: dompdf no respeta object-fit y deformaría los logos que no son cuadrados.
     */
    public function getPdfLogoStyleAttribute(): string
    {
        [$ancho, $alto] = @getimagesize((string) $this->logo_absolute_path) ?: [1, 1];
        $escala = min(88 / max(1, $ancho), 58 / max(1, $alto));

        return 'width: ' . round($ancho * $escala) . 'px; height: ' . round($alto * $escala) . 'px;';
    }

    public function getLogoAbsolutePathAttribute(): ?string
    {
        if (! filled($this->logo_path)) {
            return null;
        }

        $path = Storage::disk('public')->path((string) $this->logo_path);

        return is_file($path) ? $path : null;
    }
}
