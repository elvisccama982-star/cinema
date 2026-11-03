@component('pdf.partials.report-shell', ['branding' => $branding])
    <div class="pdf-section-title">Ventas</div>
    <table class="pdf-table">
        <thead><tr><th>Responsable</th><th>Ventas</th><th>Total</th><th>Pagado</th><th>Por cobrar</th></tr></thead>
        <tbody>
            @forelse ($ventasPorResponsable as $fila)
                <tr>
                    <td>{{ $fila->responsable }}@if ($fila->correo ?? null)<br>{{ $fila->correo }}@endif</td>
                    <td>{{ $fila->cantidad_ventas }}</td>
                    <td>S/ {{ number_format((float) $fila->total_vendido, 2) }}</td>
                    <td>S/ {{ number_format((float) $fila->total_pagado, 2) }}</td>
                    <td>S/ {{ number_format((float) $fila->total_vendido - (float) $fila->total_pagado, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Sin ventas en este periodo.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="pdf-section-title">Cobros de servicios</div>
    <table class="pdf-table">
        <thead><tr><th>Responsable</th><th>Cobros</th><th>Cobrado</th><th>Vuelto</th></tr></thead>
        <tbody>
            @forelse ($cobrosPorResponsable as $fila)
                <tr>
                    <td>{{ $fila->responsable }}@if ($fila->correo ?? null)<br>{{ $fila->correo }}@endif</td>
                    <td>{{ $fila->cantidad_cobros }}</td>
                    <td>S/ {{ number_format((float) $fila->total_cobrado, 2) }}</td>
                    <td>S/ {{ number_format((float) $fila->vuelto_entregado, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Sin cobros en este periodo.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="pdf-section-title">Servicios</div>
    <table class="pdf-table">
        <thead><tr><th>Responsable</th><th>Servicios</th><th>Total</th><th>Cortesías</th><th>Cancelados</th></tr></thead>
        <tbody>
            @forelse ($serviciosPorResponsable as $fila)
                <tr>
                    <td>{{ $fila->responsable }}@if ($fila->correo ?? null)<br>{{ $fila->correo }}@endif</td>
                    <td>{{ $fila->cantidad_servicios }}</td>
                    <td>S/ {{ number_format((float) $fila->total_servicios, 2) }}</td>
                    <td>{{ $fila->servicios_cortesia }}</td>
                    <td>{{ $fila->servicios_cancelados }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Sin servicios en este periodo.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="pdf-section-title">Caja</div>
    <table class="pdf-table">
        <thead><tr><th>Responsable</th><th>Aperturas</th><th>Cierres</th><th>Ingresos</th><th>Diferencia</th></tr></thead>
        <tbody>
            @forelse ($cajaPorResponsable as $fila)
                <tr>
                    <td>{{ $fila->responsable }}@if ($fila->correo ?? null)<br>{{ $fila->correo }}@endif</td>
                    <td>{{ $fila->aperturas }}</td>
                    <td>{{ $fila->cierres }}</td>
                    <td>S/ {{ number_format((float) $fila->total_ingresos, 2) }}</td>
                    <td>S/ {{ number_format((float) $fila->diferencia_total, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Sin movimientos de caja en este periodo.</td></tr>
            @endforelse
        </tbody>
    </table>
@endcomponent
