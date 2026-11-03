@extends('layouts.admin')
@section('title', 'Crear Alquiler')

@section('content_header')
@stop

@section('content')
<div class="container-fluid py-4">
    <!-- Tarjeta de búsqueda de DNI - Versión Responsiva -->
    <div class="row justify-content-center mb-4">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="card card-search shadow-sm">
                <div class="card-body p-3 p-md-4">
                    <h5 class="card-title text-center mb-3 text-primary">
                        <i class="fas fa-id-card-alt mr-2"></i>Verificación de Cliente
                    </h5>
                    
                    <!-- Formulario de búsqueda -->
                    <form action="{{ route('dni.search') }}" method="POST">
                        @csrf
                        <div class="input-group input-group-lg mb-3">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white border-right-0">
                                    <i class="fas fa-id-card text-primary"></i>
                                </span>
                            </div>
                            <input type="text" 
                                   class="form-control border-left-0" 
                                   id="dni" 
                                   name="dni" 
                                   placeholder="Ingrese DNI del cliente"
                                   maxlength="8" 
                                   required
                                   style="height: 50px;">
                            <div class="input-group-append">
                                <button type="submit" 
                                        class="btn btn-primary"
                                        style="height: 50px;">
                                    <i class="fas fa-search mr-1 d-none d-md-inline"></i> Buscar
                                </button>
                            </div>
                        </div>
                    </form>

                    @php
                        // Normalizar y extraer datos desde $data (posibles estructuras de la API)
                        $nombreCompleto = null;
                        $fechaNacimiento = null;
                        $apiEstado = null;

                        if (isset($data) && is_array($data)) {
                            // Algunas variantes: $data['resultado']['nombre_completo'] o $data['nombre_completo']
                            if (isset($data['resultado']) && is_array($data['resultado'])) {
                                $nombreCompleto = $data['resultado']['nombre_completo'] ?? $data['resultado']['nombre_completo'] ?? null;
                                $fechaNacimiento = $data['resultado']['fecha_nacimiento'] ?? $data['resultado']['fechaNacimiento'] ?? null;
                                $apiEstado = $data['resultado']['estado'] ?? $data['estado'] ?? null;
                            }

                            // Alternativa raíz
                            $nombreCompleto = $nombreCompleto ?? $data['nombre_completo'] ?? $data['nombreCompleto'] ?? null;
                            $fechaNacimiento = $fechaNacimiento ?? $data['fecha_nacimiento'] ?? $data['fechaNacimiento'] ?? null;
                            $apiEstado = $apiEstado ?? ($data['estado'] ?? null);
                        }

                        // Formatear fecha si viene en "YYYY-MM-DD" o "DD/MM/YYYY"
                        $fechaFormateada = null;
                        if ($fechaNacimiento) {
                            // Intentar detectar guiones (Y-m-d) y convertir a d/m/Y
                            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaNacimiento)) {
                                $fechaFormateada = \Carbon\Carbon::createFromFormat('Y-m-d', $fechaNacimiento)->format('d/m/Y');
                            } elseif (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $fechaNacimiento)) {
                                $fechaFormateada = $fechaNacimiento;
                            } else {
                                // intento general con strtotime
                                $ts = strtotime($fechaNacimiento);
                                if ($ts !== false) {
                                    $fechaFormateada = date('d/m/Y', $ts);
                                } else {
                                    $fechaFormateada = $fechaNacimiento; // dejar tal cual
                                }
                            }
                        }

                        // Campo que llenaremos automáticamente en el formulario principal (si hay datos)
                        $clienteValue = old('cliente', $nombreCompleto ?? '');
                    @endphp

                    <!-- Resultados de búsqueda -->
                    @if(!empty($nombreCompleto))
                        <div class="alert alert-success alert-dismissible fade show mt-3">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-check-circle fa-2x mr-3"></i>
                                <div>
                                    <h6 class="alert-heading mb-1">Cliente encontrado</h6>
                                    <p class="mb-0"><strong>Nombre completo:</strong> {{ $nombreCompleto }}</p>
                                    @if($fechaFormateada)
                                        <p class="mb-0"><strong>Fecha de nacimiento:</strong> {{ $fechaFormateada }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @elseif(isset($data) && $apiEstado === false)
                        <div class="alert alert-danger alert-dismissible fade show mt-3">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-exclamation-circle fa-2x mr-3"></i>
                                <div>
                                    <h6 class="alert-heading mb-1">Cliente no encontrado</h6>
                                    <p class="mb-0">No se encontraron resultados para el DNI ingresado</p>
                                </div>
                            </div>
                        </div>
                    @elseif(isset($data))
                        <div class="alert alert-warning alert-dismissible fade show mt-3">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-info-circle fa-2x mr-3"></i>
                                <div>
                                    <h6 class="alert-heading mb-1">Respuesta de la API</h6>
                                    <p class="mb-0">La API respondió pero no se pudo obtener nombre o fecha.</p>
                                </div>
                            </div>
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>

    <!-- Resto del formulario de alquiler -->
    <div class="row justify-content-center">
        <div class="col-12 col-lg-10">
            <div class="card card-form">
                <div class="card-header bg-primary-gradient">
                    <h3 class="card-title mb-0 text-white">
                        <i class="fas fa-ticket-alt mr-2"></i>Datos del Alquiler
                    </h3>
                </div>
                <div class="card-body p-3 p-md-4">
                    @if ($errors->any())
                        <div class="alert alert-danger border-left-danger">
                            <h5 class="alert-heading d-flex align-items-center">
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                <span>Por favor corrige los siguientes errores:</span>
                            </h5>
                            <ul class="mb-0 ml-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form id="alquiler-form" action="{{ route('alquileres.store') }}" method="POST">
                        @csrf

                        {{-- Campo oculto para enviar fecha de nacimiento si la API la devolvió --}}
                        <input type="hidden" name="fecha_nacimiento" id="fecha_nacimiento" value="{{ $fechaFormateada ?? old('fecha_nacimiento') }}">

                        <div class="row">
                            <!-- Columna Izquierda -->
                            <div class="col-md-6">
                                <!-- Película -->
                                <div class="form-group mb-3 mb-md-4">
                                    <label for="pelicula_search" class="form-label">
                                        <i class="fas fa-film text-primary mr-2"></i>Selección de Película
                                    </label>
                                    <div class="position-relative">
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text bg-light">
                                                    <i class="fas fa-search"></i>
                                                </span>
                                            </div>
                                            <input type="text" id="pelicula_search" class="form-control" 
                                                placeholder="Buscar película por título..." autocomplete="off" required>
                                        </div>
                                        <div id="search-results" class="search-results list-group mt-1 shadow-sm" style="display: none;"></div>
                                    </div>
                                    <input type="hidden" name="pelicula_id" id="pelicula_id">
                                    <input type="hidden" id="duracion_pelicula">
                                    
                                    <div id="selected-movie" class="mt-3 d-none">
                                        <div class="selected-movie-card d-flex align-items-center p-2 border rounded">
                                            <div id="movie-poster" class="mr-3 rounded bg-light" style="width: 60px; height: 80px; display: flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-film text-muted fa-2x"></i>
                                            </div>
                                            <div>
                                                <h6 id="movie-title" class="mb-1 font-weight-bold">Título de película</h6>
                                                <p class="mb-0 text-muted small">
                                                    <i class="far fa-clock mr-1"></i>
                                                    <span id="movie-duration">0</span> minutos
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Selección de Sala -->
                                @if(isset($salas) && count($salas) > 0)
                                    <div class="form-group mb-3 mb-md-4">
                                        <label for="sala_id" class="form-label">
                                            <i class="fas fa-door-open text-primary mr-2"></i>Sala
                                        </label>
                                        <select name="sala_id" id="sala_id" class="form-control select2" required>
                                            <option value="" disabled selected>Seleccione una sala</option>
                                            @foreach ($salas as $sala)
                                                <option value="{{ $sala->id }}" {{ old('sala_id') == $sala->id ? 'selected' : '' }}>
                                                    {{ $sala->nombre }} ({{ $sala->tipo }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @else
                                    <div class="alert alert-warning border-left-warning">
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-exclamation-triangle text-warning mr-3 fa-2x"></i>
                                            <div>
                                                <h5 class="mb-1">Sin salas disponibles</h5>
                                                <p class="mb-0">No hay salas registradas en el sistema.</p>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                            
                            <!-- Columna Derecha -->
                            <div class="col-md-6">
                                <!-- Datos del Cliente -->
                                <div class="form-group mb-3 mb-md-4">
                                    <label for="cliente" class="form-label">
                                        <i class="fas fa-user text-primary mr-2"></i>Cliente
                                    </label>
                                    <input type="text" class="form-control" id="cliente" name="cliente" 
                                        placeholder="Nombre completo del cliente" 
                                        value="{{ $clienteValue }}"
                                        required>
                                </div>

                                <!-- Opción Cumpleaños: Pone precio = 0 y lo bloquea -->
                                <div class="form-group d-flex align-items-center mb-4">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="is_cumple" name="is_cumple" value="1">
                                        <label class="custom-control-label" for="is_cumple">
                                            <i class="fas fa-birthday-cake text-warning"></i> Es cumpleaños (alquiler gratis)
                                        </label>
                                    </div>
                                </div>

                                <!-- Horario -->
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="hora_entrada" class="form-label">
                                                <i class="fas fa-hourglass-start text-primary mr-2"></i>Entrada
                                            </label>
                                            <input type="time" name="hora_entrada" id="hora_entrada" 
                                                class="form-control" value="{{ old('hora_entrada') }}" required>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="hora_salida" class="form-label">
                                                <i class="fas fa-hourglass-end text-primary mr-2"></i>Salida
                                            </label>
                                            <input type="time" name="hora_salida" id="hora_salida" 
                                                class="form-control bg-light" value="{{ old('hora_salida') }}" readonly>
                                        </div>
                                    </div>
                                </div>

                                <!-- Precio -->
                                <div class="form-group">
                                    <label for="precio" class="form-label">
                                        <i class="fas fa-tag text-primary mr-2"></i>Precio
                                    </label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text bg-light">S/</span>
                                        </div>
                                        <input type="number" name="precio" id="precio" class="form-control" 
                                            step="0.01" min="0" placeholder="0.00" value="{{ old('precio', '0.00') }}" required>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Botones de acción -->
                        <div class="d-flex flex-column flex-md-row justify-content-end mt-4 pt-3 border-top">
                            <a href="{{ route('alquileres.index') }}" class="btn btn-outline-secondary btn-lg mx-0 mx-md-2 mb-2 mb-md-0">
                                <i class="fas fa-times mr-2"></i> Cancelar
                            </a>
                            <button type="submit" class="btn btn-success btn-lg" id="btn-submit">
                                <i class="fas fa-save mr-2"></i> Guardar Alquiler
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('css')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
/* (mantén tus estilos aquí; los recorté en esta respuesta por brevedad si quieres los mismos que tenías pegados) */
</style>
@endpush

@section('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    $('.select2').select2({ width: '100%' });

    // Si la vista fue cargada con datos desde el controlador, rellenar inputs (cliente y fecha_nacimiento)
    @if(!empty($nombreCompleto))
        $('#cliente').val(@json($nombreCompleto));
    @endif

    @if(!empty($fechaFormateada))
        $('#fecha_nacimiento').val(@json($fechaFormateada));
    @endif

    // lógica cumple: si el admin marca la casilla, precio = 0
    const $chkCumple = $('#is_cumple');
    const $precioInput = $('#precio');
    let precioOriginal = parseFloat($precioInput.val() || 0) || 0;

    $chkCumple.on('change', function() {
        if ($(this).is(':checked')) {
            precioOriginal = parseFloat($precioInput.val() || 0) || 0;
            $precioInput.val('0.00').prop('readonly', true);
            Swal.fire('Cumpleaños', 'Alquiler marcado como gratuito por cumpleaños.', 'info');
        } else {
            $precioInput.prop('readonly', false).val(precioOriginal.toFixed(2));
        }
    });

    // cálculo de hora_salida cuando se selecciona hora_entrada y duración
    $('#hora_entrada').on('change', function() {
        if ($('#duracion_pelicula').val()) calcularHoraSalida();
    });

    function calcularHoraSalida() {
        let horaEntrada = $('#hora_entrada').val();
        let duracion = parseInt($('#duracion_pelicula').val() || 0);
        if (!horaEntrada || !duracion) return;
        let parts = horaEntrada.split(':');
        let totalMin = parseInt(parts[0]) * 60 + parseInt(parts[1]);
        totalMin += duracion;
        let h = Math.floor((totalMin % (24*60)) / 60);
        let m = totalMin % 60;
        $('#hora_salida').val((h<10?'0':'')+h+':'+(m<10?'0':'')+m);
    }

    // búsquedas y selección de película (igual que tenías)
    $('#pelicula_search').on('keyup', function() {
        var searchTerm = $(this).val();
        $('#search-results').hide();
        if (searchTerm.length > 2) {
            $.ajax({
                url: '{{ route('peliculas.search') }}',
                method: 'GET',
                data: { term: searchTerm },
                success: function(response) {
                    $('#search-results').empty();
                    if(response.peliculas.length > 0) {
                        response.peliculas.forEach(function(pelicula) {
                            $('#search-results').append(
                                '<a href="#" class="d-flex align-items-center" ' +
                                'data-id="' + pelicula.id + '" ' +
                                'data-title="' + pelicula.titulo + '" ' +
                                'data-duracion="' + pelicula.duracion + '" ' +
                                'data-imagen="' + (pelicula.imagen ? pelicula.imagen : '') + '">' +
                                (pelicula.imagen ? '<img src="/storage/' + pelicula.imagen + '" class="rounded mr-3" width="35" height="50" style="object-fit: cover;">' : 
                                '<div class="rounded mr-3 bg-light d-flex align-items-center justify-content-center" style="width: 35px; height: 50px;"><i class="fas fa-film text-muted"></i></div>') +
                                '<div>' +
                                '<div class="font-weight-medium">' + pelicula.titulo + '</div>' +
                                '<div class="text-muted small">' + pelicula.duracion + ' min</div>' +
                                '</div></a>'
                            );
                        });
                        $('#search-results').show();
                    } else {
                        $('#search-results').append(
                            '<div class="py-3 text-center text-muted">' +
                            '<i class="fas fa-search mb-2"></i>' +
                            '<p class="mb-0 small">No se encontraron películas</p>' +
                            '</div>'
                        );
                        $('#search-results').show();
                    }
                },
                error: function() {
                    console.error('Error al buscar películas');
                }
            });
        }
    });

    $('#search-results').on('click', 'a', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        var title = $(this).data('title');
        var duracion = $(this).data('duracion');
        var imagen = $(this).data('imagen');
        
        $('#pelicula_search').val(title);
        $('#pelicula_id').val(id);
        $('#duracion_pelicula').val(duracion);
        $('#search-results').hide();
        
        $('#movie-title').text(title);
        $('#movie-duration').text(duracion);
        
        if (imagen) {
            $('#movie-poster').html('<img src="/storage/' + imagen + '" class="img-fluid rounded" style="width: 50px; height: 70px; object-fit: cover;">');
        } else {
            $('#movie-poster').html('<i class="fas fa-film text-muted fa-2x"></i>');
        }
        $('#selected-movie').removeClass('d-none');

        if ($('#hora_entrada').val()) calcularHoraSalida();
    });

    // validar solo números en DNI
    $('#dni').on('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
    });

    // Submit del formulario (confirmación)
    $('#alquiler-form').submit(function(e) {
        // Dejar que el backend valide; aquí puedes mostrar confirmación si deseas.
        // No preventDefault para permitir envío normal.
    });

});
</script>
@endsection
