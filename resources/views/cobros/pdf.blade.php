@component('pdf.partials.report-shell', ['branding' => $branding])
    <div class="pdf-section-title">Cobros registrados</div>

    <table class="pdf-table">
        <thead>
            <tr>
                <th width="7%">ID</th>
                <th width="18%">Cliente</th>
                <th width="18%">Película</th>
                <th width="12%">Sala</th>
                <th width="10%">Monto</th>
                <th width="10%">Vuelto</th>
                <th width="13%">Fecha cobro</th>
                <th width="12%">Registrado por</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($cobros as $cobro)
                <tr>
                    <td>{{ $cobro->id }}</td>
                    <td>{{ $cobro->alquiler->cliente ?? 'Cliente no registrado' }}</td>
                    <td>{{ optional($cobro->alquiler->pelicula)->titulo ?? 'Sin película' }}</td>
                    <td>{{ optional($cobro->alquiler->sala)->nombre ?? 'Sin sala' }}</td>
                    <td>S/ {{ number_format((float) $cobro->monto, 2) }}</td>
                    <td>S/ {{ number_format((float) $cobro->vuelto, 2) }}</td>
                    <td>{{ optional($cobro->fecha_cobro)->format('d/m/Y H:i') ?? 'Sin fecha' }}</td>
                    <td>{{ optional($cobro->registradoPor)->name ?? 'Sistema' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">No hay cobros registrados para mostrar.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endcomponent
