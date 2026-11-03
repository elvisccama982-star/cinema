<?php

namespace App\Support;

use Barryvdh\DomPDF\PDF;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class TicketPdf
{
    private const ANCHO_80MM = 226.77;

    /**
     * QR generado en el servidor: el ticket no depende de internet ni envía sus datos a terceros.
     */
    public static function qr(string $datos): ?string
    {
        try {
            return 'data:image/svg+xml;base64,' . base64_encode(QrCode::format('svg')->size(110)->margin(1)->generate($datos));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Un ticket es una sola tira de papel: si el contenido no cabe, se alarga en vez de partirse en dos hojas.
     */
    public static function crear(string $vista, array $datos, float $alto): PDF
    {
        $pdf = self::generar($vista, $datos, $alto);
        $hojas = $pdf->getDomPDF()->getCanvas()->get_page_count();

        return $hojas > 1 ? self::generar($vista, $datos, $alto * $hojas) : $pdf;
    }

    private static function generar(string $vista, array $datos, float $alto): PDF
    {
        $pdf = app('dompdf.wrapper');
        $pdf->loadView($vista, $datos)->setPaper([0, 0, self::ANCHO_80MM, $alto], 'portrait');
        $pdf->render();

        return $pdf;
    }
}
