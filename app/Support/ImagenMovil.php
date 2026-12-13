<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Versión liviana de una imagen para la app (pósters y fotos de productos).
 *
 * Un póster original puede pesar más de 1 MB: en datos móviles tarda y el servidor
 * de pruebas (`php artisan serve`) corta esas descargas a medias en el celular.
 * La miniatura se crea una sola vez y queda guardada junto a las demás imágenes.
 */
class ImagenMovil
{
    private const ANCHO = 360;

    private const CARPETA = 'movil';

    /** URL de la miniatura; si no se puede crear, la de la imagen original. */
    public static function url(?string $ruta, int $ancho = self::ANCHO): ?string
    {
        if (blank($ruta)) {
            return null;
        }

        $ruta = ltrim(str_replace('\\', '/', $ruta), '/');
        $disco = Storage::disk('public');

        if (! $disco->exists($ruta)) {
            return null;
        }

        // Cada tamaño en su carpeta: movil/ (listas) y movil600/ (detalle)
        $miniatura = self::CARPETA . ($ancho === self::ANCHO ? '' : $ancho) . '/' . preg_replace('/\.[^.\/]+$/', '', $ruta) . '.jpg';

        if (! $disco->exists($miniatura) || $disco->lastModified($miniatura) < $disco->lastModified($ruta)) {
            if (! self::crear($disco->path($ruta), $miniatura, $ancho)) {
                return self::publica($ruta);
            }
        }

        return self::publica($miniatura);
    }

    private static function crear(string $origen, string $destino, int $anchoMaximo): bool
    {
        if (! function_exists('imagecreatefromstring')) {
            return false;
        }

        $contenido = @file_get_contents($origen);
        $imagen = $contenido !== false ? @imagecreatefromstring($contenido) : false;

        if (! $imagen) {
            return false;
        }

        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $nuevoAncho = min($anchoMaximo, $ancho);
        $nuevoAlto = max(1, (int) round($alto * $nuevoAncho / max(1, $ancho)));

        $lienzo = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
        // Fondo blanco para PNG con transparencia (el JPG no la tiene)
        imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255));
        imagecopyresampled($lienzo, $imagen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

        ob_start();
        imagejpeg($lienzo, null, 74);
        $bytes = ob_get_clean();
        imagedestroy($imagen);
        imagedestroy($lienzo);

        return $bytes !== false && Storage::disk('public')->put($destino, $bytes);
    }

    private static function publica(string $ruta): string
    {
        // Por /media y no como archivo suelto: en Windows el servidor de pruebas corta a medias
        // los archivos estáticos que pide el celular; lo que envía Laravel sí llega completo
        return route('media.file', ['path' => $ruta]);
    }
}
