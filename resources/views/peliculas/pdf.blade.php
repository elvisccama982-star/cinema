@component('pdf.partials.report-shell', ['branding' => $branding])
    <div class="pdf-section-title">Listado de peliculas</div>

    <table class="pdf-table">
        <thead>
            <tr>
                <th width="7%">ID</th>
                <th width="33%">Titulo</th>
                <th width="18%">Categoria</th>
                <th width="14%">Formato</th>
                <th width="14%">Duracion</th>
                <th width="14%">Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($peliculas as $pelicula)
                <tr>
                    <td>{{ $pelicula->id }}</td>
                    <td><strong>{{ $pelicula->titulo }}</strong></td>
                    <td>{{ $pelicula->categoria->nombre ?? 'Sin categoria' }}</td>
                    <td>{{ $pelicula->formato ?: 'No definido' }}</td>
                    <td>{{ $pelicula->duracion_formato ?? ($pelicula->duracion ? $pelicula->duracion . ' min' : 'No definida') }}</td>
                    <td>{{ ucfirst($pelicula->estado ?? 'sin estado') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">No hay peliculas registradas para mostrar.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endcomponent
