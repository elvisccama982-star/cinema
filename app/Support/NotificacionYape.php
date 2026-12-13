<?php

namespace App\Support;

/**
 * Lee el texto de la notificación de Yape. Ejemplo real:
 * "Erika Lor* te envió un pago por S/ 0.1. El cód. de seguridad es: 581"
 *
 * La lectura vive en el servidor: si Yape cambia el texto, se corrige aquí
 * sin tener que reinstalar la app.
 */
class NotificacionYape
{
    /** @return array{monto: float, remitente: string, codigo: ?string}|null */
    public static function leer(string $texto): ?array
    {
        $texto = trim(preg_replace('/\s+/u', ' ', $texto));
        // Algunos celulares juntan el título "Yape!" con el texto
        $texto = preg_replace('/^yape(?:!|\s*[:\-])\s*(?=\S)/iu', '', $texto);

        $patron = '/^(?<nombre>.+?)\s+te\s+envi[oó]\s+un\s+pago\s+por\s+S\/\.?\s*(?<monto>\d+(?:,\d{3})*(?:\.\d{1,2})?)/iu';
        if (! preg_match($patron, $texto, $m)) {
            return null;
        }

        $monto = (float) str_replace(',', '', $m['monto']);
        if ($monto <= 0) {
            return null;
        }

        $codigo = preg_match('/seguridad\s+es:?\s*(\d{3,6})/iu', $texto, $c) ? $c[1] : null;

        return [
            'monto' => round($monto, 2),
            'remitente' => mb_substr(trim($m['nombre']), 0, 120),
            'codigo' => $codigo,
        ];
    }
}
