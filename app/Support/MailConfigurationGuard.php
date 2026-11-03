<?php

namespace App\Support;

class MailConfigurationGuard
{
    public static function errorMessage(): ?string
    {
        $defaultMailer = (string) config('mail.default');

        if ($defaultMailer === 'log') {
            return 'El envio de correo esta en modo log. Cambia MAIL_MAILER a smtp o failover para enviar correos reales.';
        }

        if (in_array($defaultMailer, ['smtp', 'failover'], true)) {
            $host = (string) config('mail.mailers.smtp.host');
            $username = (string) config('mail.mailers.smtp.username');
            $password = (string) config('mail.mailers.smtp.password');
            $from = (string) config('mail.from.address');

            if ($host === '' || $username === '' || $from === '') {
                return 'Falta configurar MAIL_HOST, MAIL_USERNAME o MAIL_FROM_ADDRESS para enviar correos.';
            }

            if ($defaultMailer === 'smtp' && $password === '') {
                return 'Falta configurar MAIL_PASSWORD para enviar correos por SMTP.';
            }
        }

        return null;
    }
}
