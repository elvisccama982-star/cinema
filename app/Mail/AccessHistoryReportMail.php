<?php

namespace App\Mail;

use App\Support\MailDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccessHistoryReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public array $summary,
        public array $rows,
        public string $rangeLabel,
        public ?string $observacion,
        public string $sentBy
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: MailDelivery::remitente(),
            subject: 'Historial de accesos - ' . $this->rangeLabel,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.access-history-report',
            text: 'emails.texto.accesos',
            with: [
                'summary' => $this->summary,
                'rows' => $this->rows,
                'rangeLabel' => $this->rangeLabel,
                'observacion' => $this->observacion,
                'sentBy' => $this->sentBy,
            ],
        );
    }
}
