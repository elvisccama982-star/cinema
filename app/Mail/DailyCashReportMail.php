<?php

namespace App\Mail;

use App\Support\MailDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DailyCashReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public array $summary,
        public array $rows,
        public string $reportDate,
        public ?string $observacion,
        public string $sentBy,
        public ?string $pdf = null
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: MailDelivery::remitente(),
            subject: 'Cuadre de caja ' . $this->reportDate . ' · ' . $this->estado()['titulo'],
        );
    }

    public function content(): Content
    {
        $datos = [
            'summary' => $this->summary,
            'rows' => $this->rows,
            'reportDate' => $this->reportDate,
            'observacion' => $this->observacion,
            'sentBy' => $this->sentBy,
            'estado' => $this->estado(),
            'conAdjunto' => $this->pdf !== null,
        ];

        return new Content(view: 'emails.daily-cash-report', text: 'emails.texto.cuadre', with: $datos);
    }

    public function attachments(): array
    {
        if ($this->pdf === null) {
            return [];
        }

        $nombre = 'cuadre_caja_' . str_replace('/', '-', $this->reportDate) . '.pdf';

        return [Attachment::fromData(fn () => $this->pdf, $nombre)->withMime('application/pdf')];
    }

    /**
     * Resultado del día. Faltantes y sobrantes se miran por turno:
     * sumados, S/ 5 que faltan en un turno y S/ 5 que sobran en otro parecerían un día cuadrado.
     */
    public function estado(): array
    {
        $arqueadas = collect($this->rows)->filter(fn ($fila) => $fila['monto_contado'] !== null);
        $falta = abs((float) $arqueadas->filter(fn ($fila) => round((float) $fila['diferencia'], 2) < 0)->sum('diferencia'));
        $sobra = (float) $arqueadas->filter(fn ($fila) => round((float) $fila['diferencia'], 2) > 0)->sum('diferencia');
        $pendientes = count($this->rows) - $arqueadas->count();
        $soles = fn (float $monto) => 'S/ ' . number_format($monto, 2);
        $sinArqueo = $pendientes === 1 ? '1 caja sigue sin arqueo.' : $pendientes . ' cajas siguen sin arqueo.';

        if ($this->rows === []) {
            return ['tono' => 'info', 'titulo' => 'Sin movimientos', 'detalle' => 'No hubo turnos de caja en esta fecha.'];
        }

        if ($falta > 0) {
            $detalle = array_filter([$sobra > 0 ? 'También sobran ' . $soles($sobra) . ' en otro turno.' : null, $pendientes ? $sinArqueo : null]);

            return ['tono' => 'mal', 'titulo' => 'Falta ' . $soles($falta), 'detalle' => implode(' ', $detalle) ?: 'El efectivo contado es menor al esperado.'];
        }

        if ($sobra > 0) {
            return ['tono' => 'alerta', 'titulo' => 'Sobra ' . $soles($sobra), 'detalle' => $pendientes ? $sinArqueo : 'El efectivo contado es mayor al esperado.'];
        }

        if ($pendientes > 0) {
            return ['tono' => 'info', 'titulo' => $pendientes === 1 ? '1 caja sin arqueo' : $pendientes . ' cajas sin arqueo', 'detalle' => 'El cuadre estará completo cuando se cierren.'];
        }

        return ['tono' => 'ok', 'titulo' => 'Caja cuadrada', 'detalle' => 'El efectivo contado coincide con el esperado.'];
    }
}
