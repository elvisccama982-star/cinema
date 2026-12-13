<?php

namespace App\Mail;

use App\Models\User;
use App\Support\MailDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UserCredentialMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $temporaryPassword,
        public string $loginUrl
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: MailDelivery::remitente(),
            subject: 'Tus datos de acceso a ' . \App\Models\CompanySetting::current()->display_name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.user-credentials',
            text: 'emails.texto.credenciales',
            with: [
                'user' => $this->user,
                'temporaryPassword' => $this->temporaryPassword,
                'loginUrl' => $this->loginUrl,
            ],
        );
    }
}
