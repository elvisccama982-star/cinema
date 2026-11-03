<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\CompanySetting;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Throwable;

class MailDelivery
{
    /**
     * Envía un correo usando el mailer configurado y deja trazas útiles si falla.
     *
     * @throws \Throwable
     */
    public static function send(string $to, Mailable $mailable, array $context = []): void
    {
        $recipient = trim($to);

        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('El destinatario no tiene un formato de correo valido.');
        }

        $mailer = (string) config('mail.default', 'smtp');

        try {
            Mail::mailer($mailer)->to($recipient)->send($mailable);
        } catch (Throwable $exception) {
            Log::error('mail.delivery_failed', [
                'mailer' => $mailer,
                'recipient' => $recipient,
                'mailable' => $mailable::class,
                'context' => $context,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    /** Sale con el nombre de la empresa configurado en el sistema. */
    public static function remitente(): Address
    {
        return new Address(config('mail.from.address'), CompanySetting::current()->display_name);
    }

    /** Explica el fallo en palabras que permitan resolverlo, sin mostrar datos de la cuenta. */
    public static function motivo(Throwable $exception): string
    {
        $mensaje = $exception->getMessage();

        if (str_contains($mensaje, '535') || stripos($mensaje, 'authenticate') !== false) {
            return 'El servidor de correo rechazó el usuario o la clave. Si usas Gmail, crea una contraseña de aplicación y ponla en MAIL_PASSWORD.';
        }

        if (stripos($mensaje, 'Connection') !== false || stripos($mensaje, 'timed out') !== false || stripos($mensaje, 'getaddrinfo') !== false) {
            return 'No se pudo conectar con el servidor de correo. Revisa la conexión a internet y vuelve a intentar.';
        }

        if (preg_match('/\b55[0-3]\b/', $mensaje)) {
            return 'El servidor de correo rechazó la dirección de destino. Revísala y vuelve a intentar.';
        }

        return 'No se pudo enviar el correo. Vuelve a intentar en unos minutos.';
    }

    /** Últimos correos usados en un envío, para sugerirlos en el formulario. */
    public static function destinosRecientes(string $accion, int $maximo = 5): array
    {
        return AuditLog::where('action', $accion)
            ->latest('id')
            ->limit(30)
            ->get(['metadata'])
            ->map(fn (AuditLog $log) => $log->metadata['destinatario'] ?? null)
            ->filter(fn ($correo) => filter_var($correo, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->take($maximo)
            ->values()
            ->all();
    }
}
