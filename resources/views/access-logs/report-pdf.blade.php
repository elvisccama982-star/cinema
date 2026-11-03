@component('pdf.partials.report-shell', ['branding' => $branding])
    <table class="pdf-table">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Evento</th>
                <th>Usuario</th>
                <th>Correo</th>
                <th>Realizado por</th>
                <th>IP</th>
                <th>Dispositivo</th>
                <th>Estado</th>
                <th>Detalle</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['fecha'] }}</td>
                    <td>{{ $row['evento'] }}</td>
                    <td>{{ $row['usuario'] }}</td>
                    <td>{{ $row['correo'] }}</td>
                    <td>{{ $row['actor'] }}</td>
                    <td>{{ $row['ip'] }}</td>
                    <td>{{ $row['dispositivo'] }}</td>
                    <td>{{ $row['estado'] }}</td>
                    <td>{{ $row['detalle'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9">No hay eventos para el periodo solicitado.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endcomponent
