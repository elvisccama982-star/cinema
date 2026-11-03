@extends('layouts.admin')
@section('title', 'Servicio')

<head>
    {{-- Asegúrate de que tienes este metatag para las peticiones AJAX/Fetch --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('icons/servicio.png') }}" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>

@section('content_header')
<div class="container-fluid">
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0 text-dark"><i class="fas fa-film mr-2"></i>Gestión de Alquileres</h1>
        </div>
        <div class="col-sm-6">
            <div class="float-sm-right">
                @can('crear peliculas')
                <div class="btn-group" role="group">
                    <a href="{{ route('alquiler.export-excel') }}" class="btn btn-success btn-sm" title="Exportar a Excel">
                        <i class="fas fa-file-excel mr-1"></i> Excel
                    </a>
                    <a href="" class="btn btn-danger btn-sm ml-2" target="_blank" title="Descargar PDF">
                        <i class="fas fa-file-pdf mr-1"></i> PDF
                    </a>
                    
                </div>
                @endcan
            </div>
        </div>
    </div>
</div>
@stop

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    
                    <div class="card-tools">
                        <a href="{{ route('alquileres.create') }}" class="btn btn-success btn-sm">
                            <i class="fas fa-plus-circle mr-1"></i> Nuevo Alquiler
                        </a>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
        
                    <a href="{{ route('ventas.crear') }}" class="btn btn-success">
                        <i class="fas fa-plus"></i> Vender
                    </a>
                </div>
                </div>
                
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped text-center">
                            <thead class="thead-dark">
                                <tr>
                                    <th class="align-middle">ID</th>
                                    <th class="align-middle">Película</th>
                                    <th class="align-middle">Cliente</th>
                                    <th class="align-middle">Sala</th>
                                    <th class="align-middle">Horario</th>
                                    <th class="align-middle">Precio</th>
                                    <th class="align-middle">Estado</th>
                                    <th class="align-middle">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($alquileres as $alquiler)
                                    <tr>
                                        <td class="align-middle">{{ $alquiler->id }}</td>
                                        <td class="align-middle">
                                            <div class="d-flex align-items-center justify-content-center">
                                                @if($alquiler->pelicula->imagen)
                                                    <img src="{{ asset('storage/' . $alquiler->pelicula->imagen) }}" 
                                                        alt="{{ $alquiler->pelicula->titulo }}" 
                                                        class="img-thumbnail rounded-circle mr-2" 
                                                        style="width: 40px; height: 40px; object-fit: cover;">
                                                @endif
                                                <span>{{ $alquiler->pelicula->titulo ?? 'Sin título' }}</span>
                                            </div>
                                        </td>
                                        <td class="align-middle">{{ $alquiler->cliente }}</td>
                                        <td class="align-middle">
                                            @if ($alquiler->sala)
                                                <span class="badge {{ $alquiler->sala->tipo === 'VIP' ? 'bg-warning' : 'bg-primary' }}">
                                                    {!! $alquiler->sala->tipo === 'VIP' ? '<i class="fas fa-crown"></i> VIP' : '<i class="fas fa-chair"></i> NORMAL' !!}
                                                </span>
                                                <strong>{{ $alquiler->sala->nombre }}</strong>
                                            @else
                                                <span class="text-muted">Sin sala</span>
                                            @endif
                                        </td>
                                        <td class="align-middle">
                                            <small class="d-block"><strong>Entrada:</strong> {{ $alquiler->hora_entrada }}</small>
                                            <small class="d-block"><strong>Salida:</strong> {{ $alquiler->hora_salida }}</small>
                                        </td>
                                        <td class="align-middle">
                                            <span class="badge bg-success">
                                                S/{{ number_format($alquiler->precio, 2) }}
                                            </span>
                                        </td>
                                        <td class="align-middle">
    @if ($alquiler->estado === 'pagado' || $alquiler->is_cumple)
        <span class="badge badge-success p-2">
            <i class="fas fa-check-circle mr-1"></i> Pagado
        </span>
    @else
        <span class="badge badge-warning p-2">
            <i class="fas fa-exclamation-circle mr-1"></i> Pendiente
        </span>
    @endif
</td>
                                        <td class="align-middle">
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="{{ route('alquileres.show', $alquiler) }}" 
                                                    class="btn btn-info" 
                                                    data-toggle="tooltip" 
                                                    title="Ver detalles">
                                                     <i class="fas fa-eye"></i>
                                                 </a>
                                                @can('crear peliculas')
                                                <a href="{{ route('alquileres.edit', $alquiler) }}" 
                                                    class="btn btn-warning" 
                                                    data-toggle="tooltip" 
                                                    title="Editar">
                                                     <i class="fas fa-edit"></i>
                                                 </a>
                                                 @endcan
                                                 {{-- BOTÓN ELIMINAR CORREGIDO --}}
                                                <button class="btn btn-danger btn-sm btnEliminar" 
                                                    data-id="{{ $alquiler->id }}" 
                                                    data-name="{{ $alquiler->pelicula->titulo ?? 'Alquiler ' . $alquiler->id }}"
                                                    data-toggle="tooltip" 
                                                    title="Eliminar">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                                {{-- FIN BOTÓN ELIMINAR CORREGIDO --}}
                                                
                                                @if($alquiler->estado !== 'pagado')
                                                    <button class="btn btn-success" 
                                                            onclick="abrirModalCobro({{ $alquiler->id }}, {{ $alquiler->precio }})"
                                                            data-toggle="tooltip" 
                                                            title="Cobrar">
                                                         <i class="fas fa-cash-register"></i>
                                                     </button>
                                                @endif
                                                <button class="btn btn-secondary" 
                                                    onclick="mostrarPDFTicket({{ $alquiler->id }})"
                                                    data-toggle="tooltip" 
                                                    title="Ver Ticket PDF">
                                                    <i class="fas fa-receipt"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer clearfix">
                    <div class="float-right">
                        {{ $alquileres->links('pagination::bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="modalPDFTicket" tabindex="-1" role="dialog" aria-labelledby="modalPDFTicketLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0" style="height: 80vh;">
                <iframe id="pdfTicketFrame" src="" frameborder="0" style="width:100%; height:100%;"></iframe>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalCobro" tabindex="-1" role="dialog" aria-labelledby="modalCobroLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-gradient-primary text-white">
                <h5 class="modal-title" id="modalCobroLabel">
                    <i class="fas fa-cash-register mr-2"></i>Procesar Pago
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            
            <div class="modal-body p-4">
                <input type="hidden" id="alquiler_id">
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-primary mb-2">Total a pagar:</label>
                            <div class="input-group input-group-lg">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-success text-white py-3">
                                        <i class="fas fa-dollar-sign fa-lg"></i>
                                    </span>
                                </div>
                                <input type="text" id="precio" class="form-control form-control-lg font-weight-bold border-left-0 bg-light" readonly style="font-size: 1.25rem;">
                            </div>
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-primary mb-2">Método de Pago:</label>
                            <select id="metodo_pago" class="form-control form-control-lg select2" onchange="mostrarOpcionesPago()" style="width: 100%">
                                <option value="efectivo">Efectivo</option>
                                <option value="yape">Yape</option>
                            </select>
                        </div>

                        <div id="pagoEfectivo">
                            <div class="form-group mb-4">
                                <label class="font-weight-bold mb-2">Monto Recibido:</label>
                                <div class="input-group input-group-lg">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-primary text-white py-3">
                                            <i class="fas fa-money-bill-wave fa-lg"></i>
                                        </span>
                                    </div>
                                    <input type="number" id="monto_pagado" name="monto_pagado" class="form-control form-control-lg" placeholder="0.00">
                                </div>
                            </div>
                            <div class="alert alert-success py-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong class="text-primary">Cambio:</strong>
                                    <span id="vuelto" class="font-weight-bold" style="font-size: 1.25rem;">S/0.00</span>
                                </div>
                            </div>
                        </div>
                        
                        <div id="pagoYape" style="display: none;">
                            <div class="card border-0 shadow-sm mb-4">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0 font-weight-bold"><i class="fas fa-qrcode mr-2"></i>Pago con Yape</h6>
                                </div>
                                <div class="card-body d-flex flex-column align-items-center justify-content-center py-4">
                                    <div class="text-center mb-3">
                                        <img src="/imagenes/yape.jpg" alt="QR de Yape" class="img-fluid rounded shadow" style="max-width: 220px; border: 1px solid #eee;">
                                    </div>
                                    <div class="alert alert-info w-100 mb-0">
                                        <i class="fas fa-info-circle mr-2"></i> Escanea el código para realizar el pago
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm mt-4 mt-md-0">
                        <div class="card-header bg-light">
                            <h6 class="mb-0 font-weight-bold"><i class="fas fa-receipt mr-2"></i>Resumen</h6>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                    <span class="text-muted">ID Alquiler:</span>
                                    <span class="font-weight-bold" id="resumenId"></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                    <span class="text-muted">Película:</span>
                                    <span class="font-weight-bold text-right" id="resumenPelicula"></span> 
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                    <span class="text-muted">Cliente:</span>
                                    <span class="font-weight-bold text-right" id="resumenCliente"></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                    <span class="text-muted">Precio:</span>
                                    <span class="font-weight-bold text-right" id="resumenPrecio"></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                    <span class="text-muted">Hora de Entrada:</span>
                                    <span class="font-weight-bold text-right" id="resumenHoraEntrada"></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                    <span class="text-muted">Hora de Salida:</span>
                                    <span class="font-weight-bold text-right" id="resumenHoraSalida"></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                    <span class="text-muted">Estado:</span>
                                    <span class="font-weight-bold text-right" id="resumenEstado"></span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                </div>
            </div>
            
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary px-4" data-dismiss="modal">
                    <i class="fas fa-times mr-2"></i> Cancelar
                </button>
                <button type="button" class="btn btn-primary px-4" onclick="procesarCobro()">
                    <i class="fas fa-check-circle mr-2"></i> Confirmar Pago
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Eliminar con código admin (Estructura original, ahora usando Bootstrap para mostrar/ocultar) --}}
{{-- Se envuelve en un modal de Bootstrap para que el JS funcione con .modal('show') --}}
<div class="modal fade" id="modalEliminar" tabindex="-1" role="dialog" aria-labelledby="modalEliminarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalEliminarLabel">Confirmar eliminación</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p>Introduce el código de administrador para eliminar el alquiler de: <strong id="alquilerNombre"></strong></p>
                <input type="password" id="codigo_admin" class="form-control" placeholder="Código admin">
                <p id="mensajeError" class="text-danger mt-2"></p>
            </div>
            <div class="modal-footer">
                <button type="button" id="cancelarEliminar" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" id="confirmarEliminar" class="btn btn-danger">Sí, eliminar</button>
            </div>
        </div>
    </div>
</div>

@section('footer')
<div class="float-right d-none d-sm-block">
    
</div>

@stop

@push('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Se toma el CSRF del meta tag para usarlo en Fetch/Ajax
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    // =================================================================
    // CÓDIGO DE ELIMINACIÓN CORREGIDO (Usando el modal simple)
    // =================================================================
    $(function () {
        let currentId = null;

        // 1. Abrir Modal al hacer clic en .btnEliminar
        $(document).on('click', '.btnEliminar', function(e) {
            e.preventDefault();
            currentId = $(this).data('id');
            // Corregido: Mostrar el nombre de la película
            $('#alquilerNombre').text($(this).data('name') || ''); 
            $('#codigo_admin').val('');
            $('#mensajeError').text('');
            // Usamos la función de Bootstrap para mostrar el modal
            $('#modalEliminar').modal('show'); 
        });

        // 2. Cancelar (usando data-dismiss="modal" en el botón Cancelar)

        // 3. Confirmar Eliminación (adaptado para usar jQuery/Fetch)
        $('#confirmarEliminar').on('click', async function(){
            const codigo = $('#codigo_admin').val().trim();
            if (!codigo) { $('#mensajeError').text('Ingresa el código.'); return; }

            try {
                const res = await fetch(`/alquileres/${currentId}/eliminar`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ codigo_admin: codigo })
                });

                const data = await res.json();
                
                if (!res.ok) { 
                    $('#mensajeError').text(data.error || 'Error al validar el código o eliminar.'); 
                    return; 
                }

                // Éxito: cerrar modal y mostrar SweetAlert
                $('#modalEliminar').modal('hide');
                Swal.fire('Eliminado', data.success || 'Alquiler eliminado', 'success').then(()=>location.reload());
            } catch (err) {
                console.error(err);
                $('#mensajeError').text('Error en la petición.');
            }
        });
    });
    // =================================================================

    function mostrarPDFTicket(id) {
        const url = `/alquileres/ticket/${id}`; // Tu ruta que genera el PDF
        document.getElementById('pdfTicketFrame').src = url;
        $('#modalPDFTicket').modal('show');
    }

    $(function () {
        $('[data-toggle="tooltip"]').tooltip();
    });

    // Función modificada para rellenar todos los campos del resumen en el modal de cobro
    function abrirModalCobro(id, precio, pelicula = '', cliente = '', horaEntrada = '', horaSalida = '', estado = '') {
        document.getElementById('alquiler_id').value = id;
        document.getElementById('precio').value = 'S/' + parseFloat(precio).toFixed(2);
        document.getElementById('monto_pagado').value = '';
        document.getElementById('vuelto').textContent = 'S/0.00';
        document.getElementById('pagoEfectivo').style.display = 'block';
        document.getElementById('pagoYape').style.display = 'none';
        document.getElementById('metodo_pago').value = 'efectivo';

        // Rellenar Resumen (Se asume que en el HTML original estaban vacíos)
        document.getElementById('resumenId').textContent = id;
        document.getElementById('resumenPelicula').textContent = pelicula;
        document.getElementById('resumenCliente').textContent = cliente;
        document.getElementById('resumenPrecio').textContent = 'S/' + parseFloat(precio).toFixed(2);
        document.getElementById('resumenHoraEntrada').textContent = horaEntrada;
        document.getElementById('resumenHoraSalida').textContent = horaSalida;
        document.getElementById('resumenEstado').textContent = estado;
        
        $('#modalCobro').modal('show');
    }

    document.getElementById("monto_pagado").addEventListener("input", function () {
        let precioText = document.getElementById("precio").value;
        let precio = parseFloat(precioText.replace('S/', ''));
        let montoPagado = parseFloat(this.value) || 0;
        let vuelto = montoPagado - precio;
        
        const vueltoElement = document.getElementById("vuelto");
        vueltoElement.textContent = 
            vuelto >= 0 ? 'S/' + vuelto.toFixed(2) : "Monto insuficiente";
            
        if(vuelto >= 0) {
            vueltoElement.classList.remove('text-danger');
            vueltoElement.classList.add('text-success');
        } else {
            vueltoElement.classList.remove('text-success');
            vueltoElement.classList.add('text-danger');
        }
    });

    function mostrarOpcionesPago() {
        let metodo = document.getElementById("metodo_pago").value;
        document.getElementById("pagoEfectivo").style.display = metodo === "efectivo" ? "block" : "none";
        document.getElementById("pagoYape").style.display = metodo === "yape" ? "block" : "none";
    }

    function procesarCobro() {
        let id = document.getElementById('alquiler_id').value;
        let metodo = document.getElementById("metodo_pago").value;
        let precio = parseFloat(document.getElementById('precio').value.replace('S/',''));
        let montoPagado = metodo === 'efectivo' ? parseFloat(document.getElementById('monto_pagado').value) : precio;


        if (metodo === "efectivo" && (isNaN(montoPagado) || montoPagado < precio)) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'El monto recibido es insuficiente o inválido',
                confirmButtonColor: '#3085d6'
            });
            return;
        }

        Swal.fire({
            title: 'Confirmar Cobro',
            html: `¿Estás seguro de procesar el cobro por <b>${document.getElementById('precio').value}</b>?`,
            icon: 'question',
            imageUrl: 'imagenes/cobro.png',
            imageWidth: 100,
            imageHeight: 100,
            imageAlt: 'Confirmación de cobro',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '<i class="fas fa-check-circle"></i> Sí, cobrar',
            cancelButtonText: '<i class="fas fa-times-circle"></i> Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                let data = { 
                    metodo_pago: metodo,
                    _token: CSRF_TOKEN 
                };
                
                if (metodo === "efectivo") {
                    data.monto = montoPagado;
                }

                $.ajax({
                    url: `/alquileres/cobrar/${id}`,
                    type: 'POST',
                    data: data,
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Cobro realizado',
                            text: response.mensaje,
                            confirmButtonColor: '#3085d6'
                        }).then(() => {
                             location.reload();
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON.message || 'Hubo un error al procesar el cobro',
                            confirmButtonColor: '#3085d6'
                        });
                    }
                });
            }
        });
    }

    // Nota: La función eliminarAlquiler original ya no es necesaria
    // porque el evento .btnEliminar usa el modal con código de admin.
    // La dejo como referencia por si quieres reactivar la eliminación simple.

</script>
@endpush

<style>
    /* Estilos específicos para el modal mejorado (TU DISEÑO ORIGINAL) */
    .bg-gradient-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
    }
    
    .modal-content {
        border-radius: 0.5rem;
        overflow: hidden;
        border: none;
    }
    
    .modal-header {
        padding: 1.25rem 1.5rem;
        border-bottom: none;
    }
    
    .modal-body {
        padding: 1.5rem;
    }
    
    .modal-footer {
        border-top: 1px solid #eee;
        padding: 1rem 1.5rem;
    }
    
    .input-group-lg .form-control,
    .input-group-lg .input-group-prepend .input-group-text {
        height: calc(2.875rem + 2px);
        padding: 0.5rem 1rem;
        font-size: 1.1rem;
    }
    
    .select2-container--default .select2-selection--single {
        height: calc(2.875rem + 2px);
        padding: 0.5rem 1rem;
    }
    
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: calc(2.875rem + 2px);
    }
    
    .card {
        border-radius: 0.5rem;
        border: none;
    }
    
    .list-group-item {
        border-color: rgba(0, 0, 0, 0.05);
        padding: 0.75rem 0;
    }
    .card-primary.card-outline {
        border-top: 3px solid #007bff;
    }
    .table-hover tbody tr:hover {
        background-color: rgba(0, 123, 255, 0.1);
    }
    .badge.bg-warning {
        color: #212529;
    }
    .select2 {
        width: 100% !important;
    }
    .img-thumbnail {
        padding: 0.25rem;
    }
</style>
@endsection
