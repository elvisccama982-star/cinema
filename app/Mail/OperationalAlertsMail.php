<?php

namespace App\Mail;

use App\Support\MailDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OperationalAlertsMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public array $summary,
        public array $alerts,
        public ?string $observacion,
        public string $sentBy
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: MailDelivery::remitente(),
            subject: 'Alertas operativas · ' . $this->estado()['titulo'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.operational-alerts',
            text: 'emails.texto.alertas',
            with: [
                'summary' => $this->summary,
                'alerts' => $this->alerts,
                'observacion' => $this->observacion,
                'sentBy' => $this->sentBy,
                'estado' => $this->estado(),
            ],
        );
    }

    public function estado(): array
    {
        $urgentes = (int) $this->summary['vencidos'] + (int) $this->summary['caja_extensa'];
        $avisos = (int) $this->summary['por_vencer'] + (int) $this->summary['stock_bajo'];

        if ($urgentes > 0) {
            return ['tono' => 'mal', 'titulo' => $urgentes === 1 ? '1 alerta urgente' : $urgentes . ' alertas urgentes', 'detalle' => 'Hay productos vencidos o cajas abiertas demasiado tiempo.'];
        }

        if ($avisos > 0) {
            return ['tono' => 'alerta', 'titulo' => $avisos === 1 ? '1 producto por revisar' : $avisos . ' productos por revisar', 'detalle' => 'Tienen stock bajo o están por vencer.'];
        }

        return ['tono' => 'ok', 'titulo' => 'Todo en orden', 'detalle' => 'Sin productos ni cajas por atender.'];
    }
}
