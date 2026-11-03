@extends('layouts.admin')

@section('title', 'Reporte diario de caja')

@section('content')
<style>
    .rd-page { display: grid; gap: 18px; padding: 6px 4px 28px; }
    .rd-card { background: var(--hp-surface); border: 1px solid var(--hp-border); border-radius: var(--hp-radius-lg); box-shadow: var(--hp-shadow); }

    /* Cabecera */
    .rd-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
    .rd-eyebrow { color: var(--hp-primary); font-size: .7rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
    .rd-head h1 { margin: 4px 0 4px; color: var(--hp-ink); font-size: 1.6rem; font-weight: 800; letter-spacing: -.01em; }
    .rd-head p { margin: 0; color: var(--hp-muted); font-size: .88rem; }
    .rd-tools { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

    .rd-datenav { display: inline-flex; align-items: center; border: 1px solid var(--hp-border); border-radius: 12px; background: var(--hp-surface); overflow: hidden; }
    .rd-datenav a, .rd-datenav button { display: grid; place-items: center; width: 38px; height: 40px; border: 0; background: transparent; color: var(--hp-muted) !important; }
    .rd-datenav a:hover { background: var(--hp-accent-soft); color: var(--hp-primary) !important; }
    .rd-datenav a.is-disabled { pointer-events: none; opacity: .35; }
    .rd-datenav input { height: 40px; padding: 0 8px; border: 0; border-left: 1px solid var(--hp-border); border-right: 1px solid var(--hp-border); background: transparent; color: var(--hp-ink); font-size: .85rem; font-weight: 700; color-scheme: light; }
    html[data-hp-theme="dark"] .rd-datenav input { color-scheme: dark; }
    .rd-datenav input:focus { outline: none; background: var(--hp-surface-2); }

    .rd-btn { display: inline-flex; align-items: center; gap: 7px; height: 40px; padding: 0 14px; border: 1px solid var(--hp-border); border-radius: 12px; background: var(--hp-surface); color: var(--hp-ink) !important; font-size: .8rem; font-weight: 700; white-space: nowrap; cursor: pointer; transition: border-color var(--hp-motion), background-color var(--hp-motion), color var(--hp-motion); }
    .rd-btn:hover { border-color: var(--hp-primary); background: var(--hp-accent-soft); color: var(--hp-primary) !important; }
    .rd-btn--primary { border-color: var(--hp-primary); background: var(--hp-primary); color: #fff !important; }
    .rd-btn--primary:hover { background: var(--hp-primary-dark); color: #fff !important; }
    .rd-btn .fa-file-excel { color: var(--hp-success); }
    .rd-btn .fa-file-pdf { color: var(--hp-danger); }

    .rd-alert { display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-radius: var(--hp-radius-md); font-size: .85rem; font-weight: 600; }
    .rd-alert--success { background: var(--hp-success-soft); color: var(--hp-success); }
    .rd-alert--error { background: var(--hp-danger-soft); color: var(--hp-danger); }

    /* Resumen */
    .rd-summary { display: grid; grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr) minmax(0, .8fr); gap: 16px; }
    .rd-panel { padding: 20px 22px; }
    .rd-panel__label { display: flex; align-items: center; justify-content: space-between; gap: 8px; color: var(--hp-muted); font-size: .8rem; font-weight: 700; }
    .rd-panel__icon { width: 34px; height: 34px; display: grid; place-items: center; border-radius: 10px; font-size: .85rem; }
    .rd-big { margin: 10px 0 14px; color: var(--hp-ink); font-size: 2rem; font-weight: 800; line-height: 1; font-variant-numeric: tabular-nums; }

    .rd-bar { display: flex; height: 10px; overflow: hidden; border-radius: 999px; background: var(--hp-surface-2); }
    .rd-bar span { height: 100%; }
    .rd-bar span + span { border-left: 2px solid var(--hp-surface); }
    .rd-legend { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-top: 14px; }
    .rd-legend div { display: flex; flex-direction: column; gap: 2px; }
    .rd-legend small { display: flex; align-items: center; gap: 6px; color: var(--hp-muted); font-size: .74rem; font-weight: 600; }
    .rd-legend small::before { content: ''; width: 8px; height: 8px; border-radius: 50%; background: var(--dot); }
    .rd-legend strong { color: var(--hp-ink); font-size: .92rem; font-variant-numeric: tabular-nums; }
    .rd-legend em { color: var(--hp-muted); font-size: .7rem; font-style: normal; }

    .rd-lines { display: grid; gap: 8px; margin-top: 12px; }
    .rd-line { display: flex; justify-content: space-between; gap: 10px; color: var(--hp-muted); font-size: .84rem; }
    .rd-line strong { color: var(--hp-ink); font-variant-numeric: tabular-nums; }
    .rd-line--total { margin-top: 2px; padding-top: 10px; border-top: 1px dashed var(--hp-border); color: var(--hp-ink); font-weight: 700; }
    .rd-note { margin-top: 12px; color: var(--hp-muted); font-size: .74rem; }

    .rd-counts { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; margin-top: 12px; }
    .rd-count { padding: 10px; border-radius: var(--hp-radius-sm); background: var(--hp-surface-2); text-align: center; }
    .rd-count strong { display: block; color: var(--hp-ink); font-size: 1.35rem; font-weight: 800; line-height: 1.1; }
    .rd-count small { color: var(--hp-muted); font-size: .7rem; font-weight: 700; }

    .tone-primary { background: var(--hp-accent-soft); color: var(--hp-primary); }
    .tone-success { background: var(--hp-success-soft); color: var(--hp-success); }
    .tone-warning { background: var(--hp-warning-soft); color: var(--hp-warning); }
    .tone-danger  { background: var(--hp-danger-soft); color: var(--hp-danger); }
    .tone-info    { background: var(--hp-info-soft); color: var(--hp-info); }
    .tone-muted   { background: var(--hp-surface-2); color: var(--hp-muted); }
    .rd-pill { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 999px; font-size: .7rem; font-weight: 800; white-space: nowrap; }

    /* Detalle por turno */
    .rd-table-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 22px 12px; }
    .rd-table-head h2 { margin: 0; color: var(--hp-ink); font-size: 1rem; font-weight: 800; }
    .rd-table-head p { margin: 2px 0 0; color: var(--hp-muted); font-size: .78rem; }
    .rd-table { width: 100%; border-collapse: collapse; }
    .rd-table th { padding: 10px 16px; border-top: 1px solid var(--hp-border); border-bottom: 1px solid var(--hp-border); background: var(--hp-surface-2); color: var(--hp-muted); font-size: .66rem; font-weight: 800; letter-spacing: .06em; text-align: left; text-transform: uppercase; white-space: nowrap; }
    .rd-table td { padding: 14px 16px; border-bottom: 1px solid var(--hp-border); color: var(--hp-ink); font-size: .84rem; vertical-align: top; }
    .rd-table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .rd-table tbody tr:hover td { background: var(--hp-surface-2); }
    .rd-table tfoot td { border-bottom: 0; background: var(--hp-surface-2); font-weight: 800; }
    .rd-ticket { display: inline-block; padding: 2px 8px; border-radius: 7px; background: var(--hp-accent-soft); color: var(--hp-primary); font-size: .76rem; font-weight: 800; font-variant-numeric: tabular-nums; }
    .rd-sub { display: block; margin-top: 4px; color: var(--hp-muted); font-size: .74rem; font-weight: 500; }
    .rd-time { font-weight: 700; font-variant-numeric: tabular-nums; }
    .rd-time i { margin: 0 6px; color: var(--hp-muted); font-size: .7rem; }
    .rd-obs { display: flex; gap: 6px; margin-top: 6px; color: var(--hp-muted); font-size: .76rem; }
    .rd-obs i { margin-top: 2px; color: var(--hp-primary); }
    .rd-empty { padding: 44px 16px; color: var(--hp-muted); text-align: center; }
    .rd-empty i { display: block; margin-bottom: 10px; color: var(--hp-primary); font-size: 2rem; opacity: .7; }

    /* Modal de correo */
    .rd-modal .modal-content { overflow: hidden; border: 1px solid var(--hp-border); border-radius: var(--hp-radius-lg); background: var(--hp-surface); color: var(--hp-ink); }
    .rd-modal .modal-header { padding: 18px 22px; border-bottom: 1px solid var(--hp-border); }
    .rd-modal .modal-title { color: var(--hp-ink); font-size: 1rem; font-weight: 800; }
    .rd-modal .modal-title i { color: var(--hp-primary); }
    .rd-modal .close { color: var(--hp-muted); text-shadow: none; }
    .rd-modal .modal-body { padding: 20px 22px; }
    .rd-modal .modal-footer { padding: 14px 22px; border-top: 1px solid var(--hp-border); background: var(--hp-surface-2); }
    .rd-field { margin-bottom: 14px; }
    .rd-field label { display: block; margin-bottom: 5px; color: var(--hp-ink); font-size: .78rem; font-weight: 700; }
    .rd-field input { width: 100%; height: 40px; padding: 0 12px; border: 1px solid var(--hp-border); border-radius: 10px; background: var(--hp-surface); color: var(--hp-ink); font-size: .875rem; }
    .rd-field input:focus { outline: none; border-color: var(--hp-primary); box-shadow: var(--hp-focus); }

    @media (max-width: 1199px) { .rd-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); } .rd-summary > :first-child { grid-column: 1 / -1; } }
    @media (max-width: 991px) {
        /* La tabla pasa a tarjetas apiladas */
        .rd-table thead { display: none; }
        .rd-table, .rd-table tbody, .rd-table tr, .rd-table td, .rd-table tfoot { display: block; width: 100%; }
        .rd-table tr { padding: 12px 18px; border-top: 1px solid var(--hp-border); }
        .rd-table td { display: flex; justify-content: space-between; gap: 12px; padding: 6px 0; border: 0; text-align: right; }
        .rd-table td::before { content: attr(data-label); color: var(--hp-muted); font-size: .72rem; font-weight: 700; text-align: left; text-transform: uppercase; letter-spacing: .05em; }
        .rd-table td[data-label=""]::before { content: none; }
        .rd-table tbody tr:hover td { background: transparent; }
        .rd-table tfoot tr { background: var(--hp-surface-2); }
        .rd-table tfoot td { background: transparent; }
    }
    @media (max-width: 575px) {
        .rd-summary { grid-template-columns: 1fr; }
        .rd-head h1 { font-size: 1.3rem; }
        .rd-tools, .rd-datenav { width: 100%; }
        .rd-datenav input { flex: 1; }
        .rd-tools .rd-btn { flex: 1; justify-content: center; }
        .rd-big { font-size: 1.6rem; }
    }
</style>

@php
    $dia = \Illuminate\Support\Carbon::parse($fecha, 'America/Lima')->locale('es');
    $hoyLima = now('America/Lima')->startOfDay();
    $esHoy = $dia->isSameDay($hoyLima);
    $soles = fn ($monto) => 'S/ ' . number_format((float) $monto, 2);

    $total = (float) $summary['total_ingresos'];
    $metodos = [
        ['label' => 'Efectivo', 'monto' => (float) $summary['efectivo'], 'color' => 'var(--hp-success)'],
        ['label' => 'Yape', 'monto' => (float) $summary['yape'], 'color' => 'var(--hp-info)'],
        ['label' => 'Otros', 'monto' => (float) $summary['otros'], 'color' => 'var(--hp-warning)'],
    ];
    $pct = fn ($monto) => $total > 0 ? round($monto * 100 / $total) : 0;

    $diferencia = (float) $summary['diferencia'];
    // Mientras haya turnos sin contar, no se puede afirmar que la caja cuadra.
    $cuadre = $summary['pendientes_arqueo'] > 0
        ? ['texto' => 'Pendiente', 'tone' => 'tone-muted', 'icon' => 'fa-clock']
        : (abs($diferencia) < 0.005
        ? ['texto' => 'Cuadra', 'tone' => 'tone-success', 'icon' => 'fa-check-circle']
        : ($diferencia > 0
            ? ['texto' => 'Sobrante', 'tone' => 'tone-warning', 'icon' => 'fa-arrow-up']
            : ['texto' => 'Faltante', 'tone' => 'tone-danger', 'icon' => 'fa-arrow-down']));
    $diffTone = fn ($d) => abs($d) < 0.005 ? 'tone-muted' : ($d > 0 ? 'tone-warning' : 'tone-danger');
@endphp

<div class="rd-page">
    {{-- Cabecera y herramientas --}}
    <div class="rd-head">
        <div>
            <span class="rd-eyebrow">Caja · Reporte diario</span>
            <h1>{{ ucfirst($dia->isoFormat('dddd D [de] MMMM')) }}</h1>
            <p>
                @if ($esHoy) <span class="rd-pill tone-primary mr-1">Hoy</span> @endif
                Aperturas, cierres, ingresos y arqueo de efectivo del día.
            </p>
        </div>

        <div class="rd-tools">
            <form method="GET" action="{{ route('caja.reporte-diario') }}" class="rd-datenav" aria-label="Elegir fecha">
                <a href="{{ route('caja.reporte-diario', ['fecha' => $dia->copy()->subDay()->format('Y-m-d')]) }}" title="Día anterior" aria-label="Día anterior"><i class="fas fa-chevron-left"></i></a>
                <input type="date" name="fecha" value="{{ $fecha }}" max="{{ $hoyLima->format('Y-m-d') }}" onchange="this.form.submit()" aria-label="Fecha">
                <a href="{{ route('caja.reporte-diario', ['fecha' => $dia->copy()->addDay()->format('Y-m-d')]) }}" class="{{ $esHoy || $dia->greaterThan($hoyLima) ? 'is-disabled' : '' }}" title="Día siguiente" aria-label="Día siguiente"><i class="fas fa-chevron-right"></i></a>
            </form>
            @unless ($esHoy)
                <a href="{{ route('caja.reporte-diario') }}" class="rd-btn">Hoy</a>
            @endunless
            <a href="{{ route('caja.reporte-diario.excel', ['fecha' => $fecha]) }}" class="rd-btn"><i class="fas fa-file-excel"></i>Excel</a>
            <a href="{{ route('caja.reporte-diario.pdf', ['fecha' => $fecha]) }}" target="_blank" class="rd-btn"><i class="fas fa-file-pdf"></i>PDF</a>
            <button type="button" class="rd-btn rd-btn--primary" data-toggle="modal" data-target="#mailCashReportModal"><i class="fas fa-paper-plane"></i>Enviar</button>
        </div>
    </div>

    @if (session('success'))
        <div class="rd-alert rd-alert--success"><i class="fas fa-check-circle"></i>{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="rd-alert rd-alert--error"><i class="fas fa-exclamation-circle"></i>{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="rd-alert rd-alert--error"><i class="fas fa-exclamation-circle"></i>{{ $errors->first() }}</div>
    @endif

    {{-- Resumen del día --}}
    <section class="rd-summary">
        <div class="rd-card rd-panel">
            <div class="rd-panel__label">Ingresos del día <span class="rd-panel__icon tone-primary"><i class="fas fa-coins"></i></span></div>
            <div class="rd-big">{{ $soles($total) }}</div>
            <div class="rd-bar" role="img" aria-label="Distribución por método de pago">
                @foreach ($metodos as $metodo)
                    @if ($metodo['monto'] > 0)
                        <span style="width: {{ $metodo['monto'] * 100 / $total }}%; background: {{ $metodo['color'] }};"></span>
                    @endif
                @endforeach
            </div>
            <div class="rd-legend">
                @foreach ($metodos as $metodo)
                    <div>
                        <small style="--dot: {{ $metodo['color'] }};">{{ $metodo['label'] }}</small>
                        <strong>{{ $soles($metodo['monto']) }}</strong>
                        <em>{{ $pct($metodo['monto']) }}%</em>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rd-card rd-panel">
            <div class="rd-panel__label">
                Arqueo de efectivo
                <span class="rd-pill {{ $cuadre['tone'] }}"><i class="fas {{ $cuadre['icon'] }}"></i>{{ $cuadre['texto'] }}</span>
            </div>
            <div class="rd-lines">
                <div class="rd-line"><span>Fondo inicial</span><strong>{{ $soles($summary['monto_apertura']) }}</strong></div>
                <div class="rd-line"><span>Efectivo esperado</span><strong>{{ $soles($summary['esperado']) }}</strong></div>
                <div class="rd-line"><span>Efectivo contado</span><strong>{{ $soles($summary['contado']) }}</strong></div>
                <div class="rd-line rd-line--total"><span>Diferencia</span><strong>{{ $diferencia > 0 ? '+' : '' }}{{ $soles($diferencia) }}</strong></div>
            </div>
            @if ($summary['pendientes_arqueo'] > 0)
                <div class="rd-note"><i class="fas fa-info-circle mr-1"></i>{{ $summary['pendientes_arqueo'] }} {{ $summary['pendientes_arqueo'] === 1 ? 'turno sigue' : 'turnos siguen' }} sin arqueo: el contado aún no está completo.</div>
            @endif
        </div>

        <div class="rd-card rd-panel">
            <div class="rd-panel__label">Turnos <span class="rd-panel__icon tone-info"><i class="fas fa-cash-register"></i></span></div>
            <div class="rd-counts">
                <div class="rd-count"><strong>{{ $summary['aperturas'] }}</strong><small>Aperturas</small></div>
                <div class="rd-count"><strong>{{ $summary['cierres'] }}</strong><small>Cierres</small></div>
                <div class="rd-count"><strong style="{{ $summary['abiertas'] > 0 ? 'color: var(--hp-warning);' : '' }}">{{ $summary['abiertas'] }}</strong><small>Abiertas</small></div>
            </div>
            @if ($summary['abiertas'] > 0)
                <div class="rd-note"><i class="fas fa-clock mr-1"></i>Hay turnos en curso; los montos pueden cambiar.</div>
            @endif
        </div>
    </section>

    {{-- Detalle por turno --}}
    <section class="rd-card">
        <div class="rd-table-head">
            <div>
                <h2>Detalle por turno</h2>
                <p>Cada fila es un turno de caja activo durante el día.</p>
            </div>
            <span class="rd-pill tone-muted">{{ count($rows) }} {{ count($rows) === 1 ? 'turno' : 'turnos' }}</span>
        </div>

        @if (count($rows))
            <table class="rd-table">
                <thead>
                    <tr>
                        <th>Turno</th>
                        <th>Horario</th>
                        <th>Responsables</th>
                        <th class="num">Ingresos</th>
                        <th class="num">Esperado</th>
                        <th class="num">Contado</th>
                        <th class="num">Diferencia</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        @php
                            $abierta = strtolower($row['estado']) === 'abierta';
                            $diff = (float) $row['diferencia'];
                            $obs = trim((string) $row['observacion_cierre']);
                            $tieneObs = $obs !== '' && $obs !== 'Sin observaciones';
                        @endphp
                        <tr>
                            <td data-label="Turno">
                                <div>
                                    <span class="rd-ticket">{{ $row['ticket_codigo'] }}</span>
                                    <span class="rd-sub">
                                        @if ($abierta)
                                            <span class="rd-pill tone-warning"><i class="fas fa-circle" style="font-size: .4rem;"></i>En curso</span>
                                        @else
                                            <span class="rd-pill tone-success"><i class="fas fa-check"></i>Cerrada</span>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td data-label="Horario">
                                <div>
                                    <span class="rd-time">
                                        {{ $row['apertura_at']?->format('h:i A') ?? '—' }}<i class="fas fa-arrow-right"></i>{{ $row['cierre_at']?->format('h:i A') ?? 'ahora' }}
                                    </span>
                                    <span class="rd-sub">
                                        @if ($row['apertura_at'] && ! $row['apertura_at']->isSameDay($dia)) Abrió el {{ $row['apertura_at']->format('d/m') }} · @endif
                                        @if ($row['cierre_at'] && ! $row['cierre_at']->isSameDay($dia)) Cerró el {{ $row['cierre_at']->format('d/m') }} · @endif
                                        {{ $row['duracion_humana'] ?: '' }}
                                    </span>
                                </div>
                            </td>
                            <td data-label="Responsables">
                                <div>
                                    {{ $row['responsable_apertura'] }}
                                    @if (! $abierta && $row['responsable_cierre'] && $row['responsable_cierre'] !== $row['responsable_apertura'])
                                        <span class="rd-sub">Cerró: {{ $row['responsable_cierre'] }}</span>
                                    @endif
                                    @if ($tieneObs)
                                        <div class="rd-obs"><i class="fas fa-comment-alt"></i><span>{{ $obs }}</span></div>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Ingresos" class="num">
                                <div>
                                    <strong>{{ $soles($row['total_ingresos']) }}</strong>
                                    <span class="rd-sub">Ef. {{ number_format($row['ingresos_efectivo'], 2) }} · Yape {{ number_format($row['ingresos_yape'], 2) }}@if ($row['ingresos_otros'] > 0) · Otros {{ number_format($row['ingresos_otros'], 2) }}@endif</span>
                                </div>
                            </td>
                            <td data-label="Esperado" class="num">{{ $soles($row['saldo_esperado_efectivo']) }}</td>
                            <td data-label="Contado" class="num">
                                @if ($row['monto_contado'] !== null)
                                    {{ $soles($row['monto_contado']) }}
                                @else
                                    <span class="rd-sub" style="margin: 0;">Pendiente</span>
                                @endif
                            </td>
                            <td data-label="Diferencia" class="num">
                                @if ($row['monto_contado'] !== null)
                                    <span class="rd-pill {{ $diffTone($diff) }}">{{ $diff > 0 ? '+' : '' }}{{ number_format($diff, 2) }}</span>
                                @else
                                    <span class="rd-sub" style="margin: 0;">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                @if (count($rows) > 1)
                    <tfoot>
                        <tr>
                            <td data-label="">Total del día</td>
                            <td data-label=""></td>
                            <td data-label=""></td>
                            <td data-label="Ingresos" class="num">{{ $soles($total) }}</td>
                            <td data-label="Esperado" class="num">{{ $soles($summary['esperado']) }}</td>
                            <td data-label="Contado" class="num">{{ $soles($summary['contado']) }}</td>
                            <td data-label="Diferencia" class="num"><span class="rd-pill {{ $diffTone($diferencia) }}">{{ $diferencia > 0 ? '+' : '' }}{{ number_format($diferencia, 2) }}</span></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        @else
            <div class="rd-empty">
                <i class="fas fa-inbox"></i>
                No hubo turnos de caja este día.
                @unless ($esHoy)
                    <div class="mt-2"><a href="{{ route('caja.reporte-diario') }}">Ver el reporte de hoy</a></div>
                @endunless
            </div>
        @endif
    </section>
</div>

{{-- Modal: enviar por correo --}}
<div class="modal fade rd-modal" id="mailCashReportModal" tabindex="-1" role="dialog" aria-labelledby="mailCashReportTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form method="POST" action="{{ route('caja.reporte-diario.email') }}">
                @csrf
                <input type="hidden" name="fecha" value="{{ $fecha }}">

                <div class="modal-header">
                    <h5 class="modal-title" id="mailCashReportTitle"><i class="fas fa-paper-plane mr-2"></i>Enviar cuadre por correo</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>

                <div class="modal-body">
                    <p class="small mb-3" style="color: var(--hp-muted);">
                        Se enviará el cuadre del <strong style="color: var(--hp-ink);">{{ $dia->format('d/m/Y') }}</strong> con el PDF adjunto.
                        <a href="{{ route('caja.reporte-diario.vista-correo', ['fecha' => $fecha]) }}" target="_blank" rel="noopener">Ver cómo se verá</a>
                    </p>
                    <div class="rd-field">
                        <label for="rd-destinatario">Correo destino</label>
                        <input id="rd-destinatario" type="email" name="destinatario" value="{{ old('destinatario') }}" placeholder="correo@dominio.com" list="destinos-correo" autocomplete="off" required>
                        @include('emails.partials.destinos', ['accion' => 'cash.daily_report_emailed'])
                    </div>
                    <div class="rd-field">
                        <label for="rd-observacion">Nota (opcional)</label>
                        <input id="rd-observacion" type="text" name="observacion" value="{{ old('observacion') }}" placeholder="Ej. revisar el faltante del turno noche" minlength="8" maxlength="255">
                    </div>
                    <div class="rd-field mb-0">
                        <label for="rd-codigo">Código de administrador</label>
                        <input id="rd-codigo" type="password" name="codigo_admin" placeholder="Código admin" autocomplete="off" required>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="rd-btn" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="rd-btn rd-btn--primary"><i class="fas fa-paper-plane"></i>Enviar correo</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@section('js')
@if (session('error') || $errors->hasAny(['destinatario', 'codigo_admin', 'observacion']))
    <script>
        jQuery(function () { jQuery('#mailCashReportModal').modal('show'); });
    </script>
@endif
@stop
