@component('pdf.partials.report-shell', ['branding' => $branding])
    <div class="pdf-section-title">Resumen operativo del dia</div>

    <table class="pdf-table" style="margin-bottom: 14px;">
        <thead>
            <tr>
                <th>Aperturas</th>
                <th>Cierres</th>
                <th>Ingreso total</th>
                <th>Efectivo</th>
                <th>Digital</th>
                <th>Diferencia</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $summary['aperturas'] }}</td>
                <td>{{ $summary['cierres'] }}</td>
                <td>S/ {{ number_format((float) $summary['total_ingresos'], 2) }}</td>
                <td>S/ {{ number_format((float) $summary['efectivo'], 2) }}</td>
                <td>S/ {{ number_format((float) $summary['digital'], 2) }}</td>
                <td>S/ {{ number_format((float) $summary['diferencia'], 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="pdf-section-title">Detalle de cajas</div>

    <table class="pdf-table">
        <thead>
            <tr>
                <th width="9%">Ticket</th>
                <th width="10%">Estado</th>
                <th width="12%">Apertura</th>
                <th width="12%">Cierre</th>
                <th width="17%">Responsables</th>
                <th width="10%">Ingresos</th>
                <th width="10%">Esperado</th>
                <th width="10%">Contado</th>
                <th width="10%">Diferencia</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['ticket_codigo'] }}</td>
                    <td>{{ ucfirst($row['estado']) }}</td>
                    <td>{{ $row['fecha_apertura'] }}</td>
                    <td>{{ $row['fecha_cierre'] }}</td>
                    <td>Apertura: {{ $row['responsable_apertura'] }} | Cierre: {{ $row['responsable_cierre'] }}</td>
                    <td>S/ {{ number_format((float) $row['total_ingresos'], 2) }}</td>
                    <td>S/ {{ number_format((float) $row['saldo_esperado_efectivo'], 2) }}</td>
                    <td>{{ $row['monto_contado'] !== null ? 'S/ ' . number_format((float) $row['monto_contado'], 2) : 'Pendiente' }}</td>
                    <td>S/ {{ number_format((float) $row['diferencia'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9">No hay movimientos para la fecha seleccionada.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endcomponent
