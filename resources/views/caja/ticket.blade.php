@php
    $embedded = request()->boolean('embed');
    $isClosed = $caja->estado === 'cerrada';
    $difference = (float) ($resumen['diferencia'] ?? 0);
    $differenceClass = $difference < 0 ? 'danger' : ($difference > 0 ? 'success' : 'neutral');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket de Caja {{ $resumen['ticket_codigo'] }}</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #eaf0f6;
            font-family: Arial, Helvetica, sans-serif;
            color: #111827;
        }

        body.is-embedded {
            background: #ffffff;
        }

        .screen {
            min-height: 100vh;
            padding: 42px 18px;
            display: grid;
            place-items: center;
        }

        .modal-shell {
            width: min(940px, 100%);
            overflow: hidden;
            border-radius: 18px;
            background: #ffffff;
            box-shadow: 0 28px 70px rgba(15, 23, 42, 0.22);
        }

        .modal-header {
            background: linear-gradient(135deg, #0f172a, #18233f);
            color: #ffffff;
            padding: 18px 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }

        .modal-title {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .modal-icon {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            background: #22c55e;
            font-weight: 900;
        }

        .modal-title h1 {
            margin: 0;
            font-size: 19px;
            line-height: 1.2;
        }

        .modal-title p {
            margin: 3px 0 0;
            font-size: 12px;
            color: rgba(255,255,255,0.72);
        }

        .close-btn,
        .print-btn,
        .ghost-btn {
            border: 0;
            cursor: pointer;
            font-weight: 800;
            font-size: 13px;
        }

        .close-btn {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            color: #ffffff;
            background: rgba(255,255,255,0.12);
        }

        .modal-body {
            display: grid;
            grid-template-columns: 380px minmax(0, 1fr);
            gap: 0;
            min-height: 610px;
        }

        .ticket-pane {
            padding: 22px;
            background: #f8fafc;
            border-right: 1px solid #e5e7eb;
            display: flex;
            align-items: flex-start;
            justify-content: center;
        }

        .details-pane {
            padding: 24px;
            background: #ffffff;
        }

        .embedded-page {
            min-height: 100vh;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 16px;
            background: #ffffff;
        }

        .ticket {
            width: 100%;
            max-width: 336px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 18px 45px rgba(15, 23, 42, 0.12);
            overflow: hidden;
        }

        .ticket-header {
            background: #0f172a;
            color: #ffffff;
            padding: 19px 17px;
            text-align: center;
        }

        .ticket-header h2 {
            font-size: 19px;
            margin: 0 0 6px;
            line-height: 1.15;
        }

        .ticket-header p {
            margin: 0;
            font-size: 11px;
            opacity: 0.82;
            letter-spacing: 0.04em;
        }

        .ticket-body {
            padding: 17px;
        }

        .section + .section {
            margin-top: 17px;
            padding-top: 17px;
            border-top: 1px dashed #d6dde7;
        }

        .title {
            font-size: 11px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: #64748b;
            margin-bottom: 12px;
        }

        .row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 9px;
            font-size: 12px;
            line-height: 1.35;
        }

        .row:last-child { margin-bottom: 0; }

        .row strong {
            text-align: right;
            max-width: 170px;
        }

        .highlight {
            background: #f1f5f9;
            border-radius: 12px;
            padding: 12px;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 11px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 900;
            text-transform: uppercase;
            color: {{ $isClosed ? '#14532d' : '#075985' }};
            background: {{ $isClosed ? '#dcfce7' : '#e0f2fe' }};
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin: 18px 0 24px;
        }

        .detail-card {
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 14px;
            background: #f8fafc;
        }

        .detail-card span {
            display: block;
            font-size: 11px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-weight: 800;
            margin-bottom: 6px;
        }

        .detail-card strong {
            display: block;
            font-size: 20px;
            color: #111827;
        }

        .detail-section {
            border-top: 1px solid #e5e7eb;
            padding-top: 18px;
            margin-top: 18px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            padding: 9px 0;
            font-size: 13px;
            border-bottom: 1px solid #f1f5f9;
        }

        .detail-row span { color: #64748b; }
        .detail-row strong { text-align: right; }

        .success { color: #15803d; }
        .danger { color: #b91c1c; }
        .info { color: #0f766e; }
        .neutral { color: #111827; }

        .modal-footer {
            padding: 16px 22px;
            border-top: 1px solid #e5e7eb;
            background: #f8fafc;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .generated {
            color: #64748b;
            font-size: 12px;
        }

        .footer-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .print-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border-radius: 999px;
            background: #16a34a;
            color: #ffffff;
            padding: 11px 17px;
        }

        .ghost-btn {
            border-radius: 999px;
            color: #334155;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            padding: 11px 17px;
        }

        @media (max-width: 860px) {
            .screen { padding: 16px; }
            .modal-body { grid-template-columns: 1fr; }
            .ticket-pane { border-right: 0; border-bottom: 1px solid #e5e7eb; }
            .details-pane { padding: 20px; }
            .detail-grid { grid-template-columns: 1fr; }
        }

        @media print {
            body,
            body.is-embedded {
                background: #ffffff;
            }

            .screen,
            .embedded-page,
            .ticket-pane {
                display: block;
                min-height: auto;
                padding: 0;
                background: #ffffff;
            }

            .modal-shell,
            .modal-body {
                display: block;
                width: auto;
                box-shadow: none;
                border-radius: 0;
                min-height: auto;
            }

            .modal-header,
            .details-pane,
            .modal-footer {
                display: none;
            }

            .ticket {
                max-width: none;
                width: 80mm;
                box-shadow: none;
                border-radius: 0;
            }
        }
    </style>
</head>
<body class="{{ $embedded ? 'is-embedded' : '' }}">
    @if (! $embedded)
        <main class="screen">
            <section class="modal-shell" role="dialog" aria-modal="true" aria-labelledby="cash-ticket-title">
                <header class="modal-header">
                    <div class="modal-title">
                        <div class="modal-icon">T</div>
                        <div>
                            <h1 id="cash-ticket-title">{{ $isClosed ? 'Ticket de Cierre de Caja' : 'Ticket de Apertura de Caja' }}</h1>
                            <p>{{ $resumen['ticket_codigo'] }} · {{ strtoupper($caja->estado) }}</p>
                        </div>
                    </div>
                    <button type="button" class="close-btn" onclick="history.length > 1 ? history.back() : window.close()">X</button>
                </header>
                <div class="modal-body">
                    <div class="ticket-pane">
    @else
        <main class="embedded-page">
    @endif

    <article class="ticket" id="ticket-print-area">
        <div class="ticket-header">
            <h2>{{ $isClosed ? 'Ticket de Cierre de Caja' : 'Ticket de Apertura de Caja' }}</h2>
            <p>{{ $resumen['ticket_codigo'] }}</p>
        </div>

        <div class="ticket-body">
            <div class="section">
                <div class="row">
                    <span>Estado</span>
                    <strong>{{ strtoupper($caja->estado) }}</strong>
                </div>
                <div class="row">
                    <span>Responsable apertura</span>
                    <strong>{{ $caja->usuarioApertura->name ?? 'Usuario' }}</strong>
                </div>
                <div class="row">
                    <span>Fecha apertura</span>
                    <strong>{{ optional($caja->fecha_apertura)->format('d/m/Y h:i A') }}</strong>
                </div>
                <div class="row">
                    <span>Fecha cierre</span>
                    <strong>{{ optional($caja->fecha_cierre)->format('d/m/Y h:i A') ?: 'Caja aun abierta' }}</strong>
                </div>
                <div class="row">
                    <span>Duracion</span>
                    <strong>{{ $resumen['duracion_humana'] }}</strong>
                </div>
            </div>

            <div class="section">
                <div class="title">Resumen</div>
                <div class="row">
                    <span>Monto de apertura</span>
                    <strong>S/ {{ number_format((float) $caja->monto_apertura, 2) }}</strong>
                </div>
                <div class="row">
                    <span>Ingresos efectivo</span>
                    <strong class="success">S/ {{ number_format((float) $resumen['ingresos_efectivo'], 2) }}</strong>
                </div>
                <div class="row">
                    <span>Ingresos Yape</span>
                    <strong class="info">S/ {{ number_format((float) $resumen['ingresos_yape'], 2) }}</strong>
                </div>
                <div class="row">
                    <span>Otros metodos</span>
                    <strong>S/ {{ number_format((float) $resumen['ingresos_otros'], 2) }}</strong>
                </div>
                <div class="row">
                    <span>Sin metodo definido</span>
                    <strong>S/ {{ number_format((float) $resumen['ingresos_sin_metodo'], 2) }}</strong>
                </div>
                <div class="row">
                    <span>Total ingresos</span>
                    <strong>S/ {{ number_format((float) $resumen['total_ingresos'], 2) }}</strong>
                </div>
            </div>

            <div class="section">
                <div class="title">Control de Caja</div>
                <div class="highlight">
                    <div class="row">
                        <span>Efectivo esperado</span>
                        <strong>S/ {{ number_format((float) $resumen['saldo_esperado_efectivo'], 2) }}</strong>
                    </div>
                    <div class="row">
                        <span>Monto contado</span>
                        <strong>
                            {{ $resumen['monto_contado'] !== null ? 'S/ ' . number_format((float) $resumen['monto_contado'], 2) : 'Pendiente' }}
                        </strong>
                    </div>
                    <div class="row">
                        <span>Diferencia</span>
                        <strong class="{{ $differenceClass }}">
                            {{ $resumen['diferencia'] !== null ? 'S/ ' . number_format($difference, 2) : 'Pendiente' }}
                        </strong>
                    </div>
                </div>
            </div>

            @if (($resumen['arqueo']['total'] ?? 0) > 0)
                <div class="section">
                    <div class="title">Arqueo contado</div>
                    @foreach ($resumen['arqueo']['items'] as $item)
                        @if ((float) ($item['subtotal'] ?? 0) > 0)
                            <div class="row">
                                <span>{{ $item['label'] }}</span>
                                <strong>S/ {{ number_format((float) ($item['amount'] ?? $item['subtotal'] ?? 0), 2) }}</strong>
                            </div>
                        @endif
                    @endforeach
                    <div class="row">
                        <span>Total arqueo</span>
                        <strong>S/ {{ number_format((float) ($resumen['arqueo']['total'] ?? 0), 2) }}</strong>
                    </div>
                </div>
            @endif

            <div class="section">
                <div class="title">Observaciones</div>
                <div class="row">
                    <span>Apertura</span>
                    <strong>{{ $caja->observacion_apertura ?: 'Sin observaciones' }}</strong>
                </div>
                <div class="row">
                    <span>Cierre</span>
                    <strong>{{ $caja->observacion_cierre ?: 'Sin observaciones' }}</strong>
                </div>
            </div>
        </div>
    </article>

    @if (! $embedded)
                    </div>
                    <aside class="details-pane">
                        <span class="status-pill">{{ $isClosed ? 'Caja cerrada' : 'Caja abierta' }}</span>
                        <div class="detail-grid">
                            <div class="detail-card">
                                <span>Total ingresos</span>
                                <strong>S/ {{ number_format((float) $resumen['total_ingresos'], 2) }}</strong>
                            </div>
                            <div class="detail-card">
                                <span>Diferencia</span>
                                <strong class="{{ $differenceClass }}">S/ {{ number_format($difference, 2) }}</strong>
                            </div>
                            <div class="detail-card">
                                <span>Efectivo</span>
                                <strong>S/ {{ number_format((float) $resumen['ingresos_efectivo'], 2) }}</strong>
                            </div>
                            <div class="detail-card">
                                <span>Yape</span>
                                <strong>S/ {{ number_format((float) $resumen['ingresos_yape'], 2) }}</strong>
                            </div>
                        </div>

                        <div class="detail-section">
                            <div class="title">Detalle del turno</div>
                            <div class="detail-row">
                                <span>Responsable apertura</span>
                                <strong>{{ $caja->usuarioApertura->name ?? 'Usuario' }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>Responsable cierre</span>
                                <strong>{{ $caja->usuarioCierre->name ?? 'Pendiente' }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>Apertura</span>
                                <strong>{{ optional($caja->fecha_apertura)->format('d/m/Y h:i A') }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>Cierre</span>
                                <strong>{{ optional($caja->fecha_cierre)->format('d/m/Y h:i A') ?: 'Caja aun abierta' }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>Duracion</span>
                                <strong>{{ $resumen['duracion_humana'] }}</strong>
                            </div>
                        </div>
                    </aside>
                </div>
                <footer class="modal-footer">
                    <div class="generated">Generado el {{ now('America/Lima')->format('d/m/Y h:i A') }}</div>
                    <div class="footer-actions">
                        <button type="button" class="ghost-btn" onclick="history.length > 1 ? history.back() : window.close()">Volver</button>
                        <button type="button" class="print-btn" onclick="window.print()">Imprimir ticket</button>
                    </div>
                </footer>
            </section>
        </main>
    @else
        </main>
    @endif
</body>
</html>
