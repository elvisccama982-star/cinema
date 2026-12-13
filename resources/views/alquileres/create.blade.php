@extends('layouts.admin')
@section('title', 'Crear Alquiler')
@section('body_class', 'hp-rental-fixed')

@section('content_header')
{{-- Se mantiene vacío para evitar el rectángulo verde superior innecesario --}}
@stop

@section('content')
<div class="container-fluid py-4 rental-create-page">
  
    <div class="row justify-content-center mb-4" id="dni-search-section">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="card card-search shadow-sm" id="dni-search-card">
                <div class="card-body p-3 p-md-4">
                    <h5 class="card-title text-center mb-3 text-primary">
                        <i class="fas fa-id-card-alt mr-2"></i>Verificación de Cliente
                    </h5>
                    
                    <div id="dni-search-form" data-dni-search-action="{{ route('dni.search') }}">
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
                                   list="clientes-dni-list"
                                   value="{{ old('dni', data_get($data ?? [], 'dni')) }}"
                                   maxlength="8" 
                                   required
                                   style="height: 50px;">
                            <div class="input-group-append">
                                <button type="button" id="dni-search-submit"
                                        class="btn btn-primary"
                                        style="height: 50px;">
                                    <i class="fas fa-search mr-1 d-none d-md-inline"></i> Buscar
                                </button>
                            </div>
                        </div>
                        <small class="text-muted d-block">
                            Primero busca en tu base local. Solo si el DNI no existe se consulta Reniec.
                        </small>
                    </div>

                    <datalist id="clientes-dni-list">
                        @foreach (($clientesDni ?? []) as $dniOption)
                            <option value="{{ $dniOption }}"></option>
                        @endforeach
                    </datalist>
                    
                    @php
                        $nombreCompleto = null;
                        $fechaNacimiento = null;
                        $fechaFormateada = null; // Para mostrar en el input y en la alerta
                        $apiEstado = null; // Para verificar el estado de la API
                        $clienteId = old('cliente_id');
                        $clienteDni = old('cliente_dni', old('dni'));
                        $fuenteCliente = null;
                        $mensajeBusqueda = null;
                        $motivoBusqueda = null;

                        $data = $data ?? []; // Asegura que $data esté definida

                        if (!empty($data)) {
                            // Intenta acceder a 'resultado' si existe, o usa $data directamente si la estructura es plana
                            $resultado = $data['resultado'] ?? $data;
                            
                            // Intenta obtener nombre completo de diferentes claves posibles
                            $nombreCompleto = $resultado['nombre_completo'] ?? $resultado['nombreCompleto'] ?? null;
                            $clienteId = old('cliente_id', $resultado['cliente_id'] ?? null);
                            $clienteDni = old('cliente_dni', $resultado['dni'] ?? old('dni'));
                            $fuenteCliente = $resultado['fuente'] ?? null;
                            $mensajeBusqueda = $data['mensaje'] ?? ($resultado['mensaje'] ?? null);
                            $motivoBusqueda = $data['motivo'] ?? ($resultado['motivo'] ?? null);
                            
                            // Intenta obtener fecha de nacimiento de diferentes claves posibles
                            $fechaNacimiento = $resultado['fecha_nacimiento'] ?? $resultado['fechaNacimiento'] ?? null;
                            
                            // Estado general de la respuesta de la API
                            $apiEstado = $data['estado'] ?? ($resultado['estado'] ?? null);

                            if ($fechaNacimiento) {
                                try {
                                    // Intenta parsear la fecha a un formato común
                                    $carbonDate = \Carbon\Carbon::parse($fechaNacimiento);
                                    $fechaFormateada = $carbonDate->format('d/m/Y');
                                } catch (\Exception $e) {
                                    // Si falla, usa la fecha tal cual
                                    $fechaFormateada = $fechaNacimiento;
                                }
                            }
                        }
                        // Valor para el input de cliente, dando prioridad a old(), luego al resultado, luego vacío
                        $selectedCliente = $selectedCliente ?? null;
                        if (empty($nombreCompleto) && $selectedCliente) {
                            $nombreCompleto = $selectedCliente->nombre_completo ?: $selectedCliente->nombre;
                            $clienteId = old('cliente_id', $selectedCliente->id);
                            $clienteDni = old('cliente_dni', $selectedCliente->dni);
                            $fuenteCliente = 'db';
                            $fechaNacimiento = optional($selectedCliente->fecha_nacimiento)->format('Y-m-d');
                            $fechaFormateada = optional($selectedCliente->fecha_nacimiento)->format('d/m/Y');
                            $apiEstado = true;
                            $mensajeBusqueda = 'Cliente recuperado desde tu base local.';
                        }
                        $clienteValue = old('cliente', $nombreCompleto ?? '');
                        // Película elegida antes de un error de validación (para no perderla)
                        $oldPelicula = old('pelicula_id') ? ($peliculas ?? collect())->firstWhere('id', (int) old('pelicula_id')) : null;
                    @endphp

                    @if(isset($apiEstado) && $apiEstado === true && !empty($nombreCompleto))
                        <div class="alert alert-success alert-dismissible fade show mt-3">
                            <div class="d-flex align-items-center">
                                {{-- ÍCONO ORIGINAL --}}
                                <i class="fas fa-check-circle fa-2x mr-3"></i>
                                <div>
                                    <h6 class="alert-heading mb-1">
                                        {{ $fuenteCliente === 'db' ? 'Cliente recuperado desde tu base de datos' : 'Cliente encontrado y guardado localmente' }}
                                    </h6>
                                    <p class="mb-0">{{ $nombreCompleto }}</p>
                                    {{-- MOSTRAR FECHA DE NACIMIENTO AQUÍ --}}
                                    @if($fechaFormateada)
                                        <p class="mb-0">Fecha de Nacimiento: {{ $fechaFormateada }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @elseif(isset($apiEstado) && $apiEstado === false)
                        <div class="alert {{ $motivoBusqueda === 'provider_error' ? 'alert-warning' : 'alert-danger' }} alert-dismissible fade show mt-3">
                            <div class="d-flex align-items-center">
                                {{-- ÍCONO ORIGINAL --}}
                                <i class="fas {{ $motivoBusqueda === 'provider_error' ? 'fa-exclamation-triangle' : 'fa-exclamation-circle' }} fa-2x mr-3"></i>
                                <div>
                                    <h6 class="alert-heading mb-1">
                                        {{ $motivoBusqueda === 'provider_error' ? 'No se pudo consultar la API externa' : 'Cliente no encontrado' }}
                                    </h6>
                                    <p class="mb-0">{{ $mensajeBusqueda ?: 'No se encontraron resultados para el DNI ingresado.' }}</p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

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

                    <form id="alquiler-form" action="{{ route('alquileres.store') }}" method="POST" novalidate>
                        @csrf
                        
                        {{-- CAMPO OCULTO PARA FECHA DE NACIMIENTO --}}
                        {{-- Se usa para la lógica de cumpleaños en JS y se envía al backend --}}
                        <input type="hidden" name="fecha_nacimiento" id="fecha_nacimiento" value="{{ $fechaFormateada ?? old('fecha_nacimiento') }}">
                        <input type="hidden" name="cliente_id" id="cliente_id" value="{{ $clienteId }}">
                        <input type="hidden" name="cliente_dni" id="cliente_dni" value="{{ $clienteDni }}">
                        <input type="hidden" name="promotion_base_amount" id="promotion_base_amount" value="{{ old('promotion_base_amount', old('precio', '0.00')) }}">

                        <div id="alquiler-wizard" class="rental-wizard" aria-label="Pasos para crear el alquiler">
                            <div class="rental-progress" role="tablist" aria-label="Progreso del alquiler">
                                <button type="button" class="rental-progress__item is-active" data-wizard-target="1" role="tab" aria-selected="true">
                                    <span class="rental-progress__number">1</span>
                                    <span><strong>Cliente</strong><small>Identificación</small></span>
                                </button>
                                <button type="button" class="rental-progress__item" data-wizard-target="2" role="tab" aria-selected="false">
                                    <span class="rental-progress__number">2</span>
                                    <span><strong>Experiencia</strong><small>Película y sala</small></span>
                                </button>
                                <button type="button" class="rental-progress__item" data-wizard-target="3" role="tab" aria-selected="false">
                                    <span class="rental-progress__number">3</span>
                                    <span><strong>Horario</strong><small>Precio y promoción</small></span>
                                </button>
                                <button type="button" class="rental-progress__item" data-wizard-target="4" role="tab" aria-selected="false">
                                    <span class="rental-progress__number">4</span>
                                    <span><strong>Confirmar</strong><small>Revisar servicio</small></span>
                                </button>
                            </div>
                            <div class="rental-workspace">
                                <div class="rental-workspace__main">
                                    <div id="rental-wizard-stages"></div>
                                </div>

                                <aside id="rental-summary" class="rental-summary" aria-live="polite">
                                    <div class="rental-summary__header">
                                        <div class="rental-summary__icon"><i class="fas fa-receipt" aria-hidden="true"></i></div>
                                        <div>
                                            <h4>Resumen del servicio</h4>
                                            <p>Se actualiza mientras completas los pasos.</p>
                                        </div>
                                    </div>
                                    <div class="rental-summary__hero">
                                        <span><i class="fas fa-ticket-alt mr-1" aria-hidden="true"></i> Alquiler</span>
                                        <strong data-summary="movie">Por configurar</strong>
                                    </div>
                                    <div class="rental-summary__details">
                                        <div class="rental-summary__row"><span>Cliente</span><strong data-summary="client">Pendiente</strong></div>
                                        <div class="rental-summary__row"><span>Sala</span><strong data-summary="room">Pendiente</strong></div>
                                        <div class="rental-summary__row"><span>Horario</span><strong data-summary="schedule">Pendiente</strong></div>
                                        <div class="rental-summary__row"><span>Promoción</span><strong data-summary="promotion">Sin cupón</strong></div>
                                    </div>
                                    <div class="rental-summary__loyalty-slot"></div>
                                    <div class="rental-summary__total">
                                        <span>Total estimado</span>
                                        <strong data-summary="total">S/ 0.00</strong>
                                    </div>
                                    <div class="rental-summary__checks">
                                        <div data-summary-check="client"><i class="far fa-circle" aria-hidden="true"></i><span>Cliente identificado</span></div>
                                        <div data-summary-check="movie"><i class="far fa-circle" aria-hidden="true"></i><span>Película seleccionada</span></div>
                                        <div data-summary-check="schedule"><i class="far fa-circle" aria-hidden="true"></i><span>Horario configurado</span></div>
                                    </div>
                                    <p class="rental-summary__secure"><i class="fas fa-lock mr-1" aria-hidden="true"></i> Los datos se guardan de forma segura.</p>
                                </aside>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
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
                                                placeholder="Buscar película por título..." autocomplete="off" required
                                                value="{{ $oldPelicula->titulo ?? '' }}">
                                        </div>
                                        <div id="search-results" class="search-results list-group mt-1 shadow-sm" style="display: none;"></div>
                                    </div>
                                    <small class="text-muted d-block mt-2">Escribe al menos 2 letras del título.</small>
                                    <input type="hidden" name="pelicula_id" id="pelicula_id" value="{{ $oldPelicula->id ?? '' }}">
                                    <input type="hidden" id="duracion_pelicula" value="{{ $oldPelicula->duracion ?? '' }}">

                                    <div id="selected-movie" class="mt-3 {{ $oldPelicula ? '' : 'd-none' }}">
                                        <div class="selected-movie-card d-flex align-items-center p-2 border rounded">
                                            <div id="movie-poster" class="mr-3 rounded bg-light" style="width: 60px; height: 80px; display: flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-film text-muted fa-2x"></i>
                                            </div>
                                            <div>
                                                <h6 id="movie-title" class="mb-1 font-weight-bold">{{ $oldPelicula->titulo ?? 'Título de película' }}</h6>
                                                <p class="mb-0 text-muted small">
                                                    <i class="far fa-clock mr-1"></i>
                                                    <span id="movie-duration">{{ $oldPelicula->duracion ?? 0 }}</span> minutos
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                @if(isset($salas) && count($salas) > 0)
                                    <div class="form-group mb-3 mb-md-4">
                                        <label for="sala_id" class="form-label">
                                            <i class="fas fa-door-open text-primary mr-2"></i>Sala
                                        </label>
                                        <select name="sala_id" id="sala_id" class="form-control select2" required>
                                            <option value="" disabled selected>Seleccione una sala</option>
                                            @foreach ($salas as $sala)
                                                <option value="{{ $sala->id }}" {{ (string) old('sala_id', request('sala_id')) === (string) $sala->id ? 'selected' : '' }}>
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
                            
                            <div class="col-md-6">
                                <div class="form-group mb-3 mb-md-4">
                                    <label for="cliente" class="form-label">
                                        <i class="fas fa-user text-primary mr-2"></i>Cliente
                                    </label>
                                    <input type="text" class="form-control" id="cliente" name="cliente" 
                                        placeholder="Nombre completo del cliente" 
                                        value="{{ $clienteValue }}"
                                        autocomplete="off"
                                        required>
                                    <div id="client-search-results" class="search-results list-group mt-1 shadow-sm" style="display: none;"></div>
                                    <small id="cliente-hint" class="text-muted d-block mt-2">
                                        Escribe nombre o DNI para reutilizar un cliente guardado sin gastar consultas externas.
                                    </small>

                                    <div class="loyalty-box border rounded p-3 mt-3" id="loyalty-box">
                                        <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap:8px;">
                                            <div>
                                                <label class="form-label mb-1" style="font-weight:700;">
                                                    <i class="fas fa-gift text-warning mr-2"></i>Fidelizacion 5 + 1
                                                </label>
                                                <small id="loyalty-hint" class="text-muted d-block">
                                                    Selecciona un cliente guardado para revisar si ya tiene una visita gratis.
                                                </small>
                                            </div>
                                            <span id="loyalty-badge" class="badge badge-light" style="font-size:.72rem;padding:7px 10px;border-radius:999px;border:1px solid var(--hp-border);">
                                                Sin premio
                                            </span>
                                        </div>

                                        <div class="row text-center mt-3">
                                            <div class="col-4">
                                                <div class="small text-muted text-uppercase" style="font-size:.68rem;">Pagadas</div>
                                                <div id="loyalty-paid-visits" style="font-size:1.2rem;font-weight:800;color:var(--hp-ink);">0</div>
                                            </div>
                                            <div class="col-4">
                                                <div class="small text-muted text-uppercase" style="font-size:.68rem;">Gratis</div>
                                                <div id="loyalty-available-rewards" style="font-size:1.2rem;font-weight:800;color:#16a34a;">0</div>
                                            </div>
                                            <div class="col-4">
                                                <div class="small text-muted text-uppercase" style="font-size:.68rem;">Faltan</div>
                                                <div id="loyalty-visits-left" style="font-size:1.2rem;font-weight:800;color:#f59e0b;">5</div>
                                            </div>
                                        </div>

                                        <div class="custom-control custom-checkbox mt-3">
                                            <input type="checkbox"
                                                   class="custom-control-input"
                                                   id="use_loyalty_reward"
                                                   name="use_loyalty_reward"
                                                   value="1"
                                                   {{ old('use_loyalty_reward') ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="use_loyalty_reward">
                                                Usar visita gratis en este servicio
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group d-flex align-items-center mb-4">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="is_cumple" name="is_cumple" value="1" {{ old('is_cumple') ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="is_cumple">
                                            <i class="fas fa-birthday-cake text-warning"></i> Cumpleaños
                                        </label>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="hora_entrada" class="form-label d-flex align-items-center justify-content-between">
                                                <span><i class="fas fa-hourglass-start text-primary mr-2"></i>Entrada</span>
                                                <button type="button" class="hp-time-now" id="hora-entrada-ahora" title="Usar la hora actual">
                                                    <i class="fas fa-bolt mr-1"></i>Ahora
                                                </button>
                                            </label>
                                            <div class="hp-time-picker" data-time-picker data-target="hora_entrada">
                                                <input type="hidden" name="hora_entrada" id="hora_entrada" value="{{ old('hora_entrada') }}" required>
                                                <button type="button" class="hp-time-trigger" aria-haspopup="dialog" aria-expanded="false">
                                                    <span class="hp-time-value">Selecciona la hora</span>
                                                    <i class="far fa-clock" aria-hidden="true"></i>
                                                </button>
                                                <div class="hp-time-menu" role="dialog" aria-label="Seleccionar hora de entrada" hidden>
                                                    <div class="hp-time-menu__heading">Selecciona la hora</div>
                                                    <div class="hp-time-menu__fields">
                                                        <select class="hp-time-select hp-time-hour" aria-label="Hora"></select>
                                                        <select class="hp-time-select hp-time-minute" aria-label="Minutos"></select>
                                                        <select class="hp-time-select hp-time-period" aria-label="Periodo">
                                                            <option value="AM">a. m.</option>
                                                            <option value="PM">p. m.</option>
                                                        </select>
                                                    </div>
                                                    <button type="button" class="hp-time-apply">Aplicar hora</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="hora_salida" class="form-label">
                                                <i class="fas fa-hourglass-end text-primary mr-2"></i>Salida
                                            </label>
                                            <div class="hp-time-picker" data-time-picker data-target="hora_salida" data-readonly="true">
                                                <input type="hidden" name="hora_salida" id="hora_salida" value="{{ old('hora_salida') }}" readonly>
                                                <button type="button" class="hp-time-trigger" aria-haspopup="dialog" aria-expanded="false" disabled>
                                                    <span class="hp-time-value">Se calcula automáticamente</span>
                                                    <i class="far fa-clock" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                            <small id="hora-salida-nota" class="text-muted d-block mt-1"></small>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="precio" class="form-label">
                                        <i class="fas fa-tag text-primary mr-2"></i>Precio
                                    </label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text bg-light">S/</span>
                                        </div>

                                        <!-- INPUT VISIBLE para el usuario: muestra "00" al cargar -->
                                        <input type="text" id="precio_display" class="form-control" 
                                               inputmode="decimal" placeholder="00" autocomplete="off"
                                               value="{{ (old('precio', '0.00') === '0.00') ? '00' : old('precio', '0.00') }}">

                                        <!-- INPUT OCULTO que realmente se enviará al servidor -->
                                        <input type="hidden" name="precio" id="precio" value="{{ old('precio', '0.00') }}">
                                    </div>
                                </div>

                                <div class="promo-box border rounded p-3 bg-light">
                                    <label for="promotion_code" class="form-label mb-2">
                                        <i class="fas fa-ticket-alt text-primary mr-2"></i>Código promocional
                                    </label>
                                    <div class="input-group">
                                        <input type="text"
                                               class="form-control text-uppercase"
                                               id="promotion_code"
                                               name="promotion_code"
                                               maxlength="30"
                                               placeholder="Ejemplo: CINE10"
                                               value="{{ old('promotion_code') }}">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-primary" id="apply-promotion-btn">
                                                <i class="fas fa-check-circle mr-1"></i>Aplicar
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary" id="clear-promotion-btn">
                                                Quitar
                                            </button>
                                        </div>
                                    </div>
                                    <small id="promotion-feedback" class="text-muted d-block mt-2">
                                        Si el cliente trae un cupon valido, aplicalo antes de guardar el servicio.
                                    </small>

                                    <div id="promotion-summary" class="promo-summary d-none mt-3">
                                        <div class="d-flex justify-content-between small mb-1">
                                            <span>Codigo activo</span>
                                            <strong id="promotion-name">-</strong>
                                        </div>
                                        <div class="d-flex justify-content-between small mb-1">
                                            <span>Precio original</span>
                                            <strong id="promotion-original">S/ 0.00</strong>
                                        </div>
                                        <div class="d-flex justify-content-between small mb-1 text-success">
                                            <span>Descuento</span>
                                            <strong id="promotion-discount">- S/ 0.00</strong>
                                        </div>
                                        <div class="d-flex justify-content-between font-weight-bold">
                                            <span>Total final</span>
                                            <strong id="promotion-final">S/ 0.00</strong>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <div class="rental-wizard-actions d-flex flex-column flex-md-row justify-content-end mt-4 pt-3 border-top">
                            <a href="{{ route('alquileres.index') }}" class="btn btn-outline-secondary btn-lg mx-0 mx-md-2 mb-2 mb-md-0" id="wizard-cancel">
                                <i class="fas fa-times mr-2"></i> Cancelar
                            </a>
                            <button type="button" class="btn btn-outline-primary btn-lg mx-0 mx-md-2 mb-2 mb-md-0" id="wizard-prev" hidden>
                                <i class="fas fa-arrow-left mr-2"></i> Atrás
                            </button>
                            <button type="button" class="btn btn-primary btn-lg mx-0 mx-md-2 mb-2 mb-md-0" id="wizard-next">
                                Siguiente <i class="fas fa-arrow-right ml-2"></i>
                            </button>
                            <button type="submit" class="btn btn-success btn-lg" id="btn-submit" hidden>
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
    /* Estilos generales con colores vibrantes */
    body {
        background-color: var(--hp-surface-2);
        color: var(--hp-ink);
    }

    .text-gradient {
        color: #00d474; /* Cambio a verde brillante */
        -webkit-text-fill-color: initial;
        background: none;
    }

    .card {
        border-radius: 8px;
        overflow: hidden;
        transition: all 0.2s ease;
        border: 1px solid var(--hp-border);
    }

    .bg-gradient-primary {
        background: #00d474; /* Cambio a verde brillante */
    }

    /* Formularios */
    .form-control {
        border-radius: 6px;
        border: 1px solid var(--hp-border);
        padding: 10px 12px;
        height: auto;
        font-size: 14px;
        transition: all 0.2s ease;
    }

    .form-control:focus {
        border-color: #00d474; /* Cambio a verde brillante */
        box-shadow: 0 0 0 2px rgba(0, 212, 116, 0.15);
    }

    .input-group-text {
        background-color: var(--hp-surface-2);
        border: 1px solid var(--hp-border);
        border-radius: 6px;
        padding: 10px 12px;
    }

    /* Botones */
    .btn {
        border-radius: 6px;
        padding: 8px 16px;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.2s ease;
    }

    /* Botón primario (verde) */
    .btn-primary {
        background: #00d474;
        border: none;
    }

    .btn-primary:hover, .btn-primary:focus {
        background: #00bd68;
        box-shadow: 0 3px 8px rgba(0, 212, 116, 0.25);
        transform: translateY(-1px);
    }
    /* Botón success (verde, para guardar) */
    .btn-success {
        background: #00d474;
        border: none;
        color: white;
    }
    .btn-success:hover {
        background: #00bd68;
        box-shadow: 0 3px 8px rgba(0, 212, 116, 0.25);
        transform: translateY(-1px);
    }


    /* Botón outline primary (verde) */
    .btn-outline-primary {
        color: #00d474;
        border-color: #00d474;
    }

    .btn-outline-primary:hover {
        background: #00d474;
        border-color: #00d474;
        color: white;
    }

    /* Botón secundario (naranja/editar) */
    .btn-warning, .btn-editar {
        background: #ff9f10;
        border: none;
        color: white;
    }

    .btn-warning:hover, .btn-editar:hover {
        background: #f59000;
        box-shadow: 0 3px 8px rgba(255, 159, 16, 0.25);
        transform: translateY(-1px);
        color: white;
    }

    /* Botón danger (rojo/eliminar) */
    .btn-danger, .btn-eliminar {
        background: #ff3b5c;
        border: none;
        color: white;
    }

    .btn-danger:hover, .btn-eliminar:hover {
        background: #e6354f;
        box-shadow: 0 3px 8px rgba(255, 59, 92, 0.25);
        transform: translateY(-1px);
    }

    /* Botón de WhatsApp (verde) */
    .btn-whatsapp {
        background: #00d474;
        border: none;
        color: white;
    }

    .btn-whatsapp:hover {
        background: #00bd68;
        box-shadow: 0 3px 8px rgba(0, 212, 116, 0.25);
        transform: translateY(-1px);
    }

    /* Botón outline secundario */
    .btn-outline-secondary {
        color: var(--hp-muted);
        border-color: var(--hp-border);
    }

    .btn-outline-secondary:hover {
        background: var(--hp-surface-2);
        color: var(--hp-muted);
        border-color: var(--hp-border);
    }

    /* Labels */
    .form-label {
        color: var(--hp-muted);
        font-size: 14px;
        font-weight: 500;
        margin-bottom: 8px;
    }

    /* Texto de acento (violeta) */
    .text-accent, .super-admin {
        color: #a64dff !important;
    }

    /* Alerts */
    .alert {
        border-radius: 6px;
        border: none;
        padding: 12px 16px;
    }

    .alert-success {
        background-color: rgba(0, 212, 116, 0.1);
        color: #007e45;
    }

    .alert-danger {
        background-color: rgba(255, 59, 92, 0.1);
        color: #d91a3d;
    }

    .alert-warning {
        background-color: rgba(255, 159, 16, 0.1);
        color: #b36b00;
    }

    /* Búsqueda de película */
    .search-results {
        position: absolute;
        z-index: 1050;
        width: 100%;
        max-height: 250px;
        overflow-y: auto;
        border-radius: 6px;
        background-color: var(--hp-surface);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
        border: 1px solid var(--hp-border);
        margin-top: 4px;
    }

    .search-results a {
        padding: 10px 12px;
        display: block;
        text-decoration: none;
        color: var(--hp-ink);
        border-bottom: 1px solid var(--hp-border);
        transition: all 0.15s ease;
    }

    .search-results a:last-child {
        border-bottom: none;
    }

    .search-results a:hover {
        background-color: var(--hp-surface-2);
    }

    .loyalty-box {
        background: linear-gradient(180deg, #fffdf5 0%, var(--hp-surface) 100%);
        border-color: #fde68a !important;
    }

    .loyalty-box.is-ready {
        box-shadow: 0 0 0 1px rgba(34, 197, 94, 0.18);
        border-color: #86efac !important;
    }

    .loyalty-box.is-empty {
        border-color: var(--hp-border) !important;
        background: var(--hp-surface-2);
    }

    .selected-movie-card {
        border-radius: 6px;
        border: 1px solid var(--hp-border);
        background-color: var(--hp-surface-2);
    }

    /* Select2 customization */
    .select2-container--default .select2-selection--single {
        height: auto;
        padding: 8px 12px;
        border: 1px solid var(--hp-border);
        border-radius: 6px;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 40px;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 24px;
        padding-left: 0;
        color: var(--hp-ink);
    }

    .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background-color: #00d474;
    }

    /* Card header */
    .card-header {
        padding: 16px;
        border-bottom: 1px solid var(--hp-border);
    }

    /* Iconos */
    .text-primary {
        color: #00d474 !important; /* Cambio a verde brillante */
    }

    .text-warning {
        color: #ff9f10 !important; /* Naranja ámbar */
    }

    .text-danger {
        color: #ff3b5c !important; /* Rojo */
    }

    .text-muted {
        color: var(--hp-muted) !important;
    }

    /* Títulos */
    h1, h2, h3, h4, h5, h6 {
        color: var(--hp-ink);
    }

    /* Estilos adicionales para formulario de confirmación */
    .border-bottom {
        border-bottom-color: var(--hp-border) !important;
    }

    /* Sombras sutiles */
    .shadow-sm {
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05), 0 1px 2px rgba(15, 23, 42, 0.03) !important;
    }

    /* Switch de Activo/Inactivo */
    .switch {
        position: relative;
        display: inline-block;
        width: 50px;
        height: 24px;
    }

    .switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }

    .slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #cbd5e1;
        transition: .4s;
        border-radius: 24px;
    }

    .slider:before {
        position: absolute;
        content: "";
        height: 18px;
        width: 18px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: .4s;
        border-radius: 50%;
    }

    input:checked + .slider {
        background-color:rgb(15, 199, 116);
    }

    input:focus + .slider {
        box-shadow: 0 0 1px #00d474;
    }

    input:checked + .slider:before {
        transform: translateX(26px);
    }

    /* Estilos para texto de roles especiales */
    .super-admin {
        color: #a64dff;
        font-weight: 500;
    }
</style>
@endpush

@push('css')
<style>
    /* Wizard de creación: flujo corto, visible y responsive. */
    .rental-wizard {
        margin-bottom: 10px;
    }

    .rental-create-page {
        max-width: 1580px;
        margin-inline: auto;
    }

    .rental-create-page .card-form {
        overflow: visible;
        border: 1px solid var(--hp-border) !important;
        border-radius: 18px !important;
        background: var(--hp-surface) !important;
        box-shadow: var(--hp-shadow) !important;
    }

    .rental-create-page .card-form > .card-header {
        min-height: 72px;
        display: flex;
        align-items: center;
        padding: 16px 24px !important;
        border-bottom: 1px solid var(--hp-border) !important;
        background: var(--hp-surface) !important;
        color: var(--hp-ink) !important;
    }

    .rental-create-page .card-form > .card-header .card-title {
        color: var(--hp-ink) !important;
        font-size: 1.02rem;
        font-weight: 850;
    }

    .rental-create-page .card-form > .card-header .card-title i {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        margin-right: 8px !important;
        border-radius: 10px;
        background: var(--hp-accent-soft);
        color: var(--hp-primary) !important;
    }

    .rental-create-page .card-form > .card-body {
        padding: 22px 24px 24px !important;
    }

    .rental-workspace {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 316px;
        gap: 18px;
        align-items: start;
    }

    #rental-wizard-stages { min-width: 0; }

    .rental-summary {
        position: sticky;
        top: 86px;
        min-width: 0;
        overflow: hidden;
        border: 1px solid var(--hp-border);
        border-top: 3px solid var(--hp-primary);
        border-radius: 15px;
        background: var(--hp-surface);
        box-shadow: 0 14px 32px rgba(15, 23, 42, .07);
    }

    .rental-summary__header {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 18px 18px 15px;
        border-bottom: 1px solid var(--hp-border);
    }

    .rental-summary__icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 36px;
        width: 36px;
        height: 36px;
        border-radius: 11px;
        background: var(--hp-accent-soft);
        color: var(--hp-primary);
    }

    .rental-summary__header h4 { margin: 0; color: var(--hp-ink); font-size: .9rem; font-weight: 850; }
    .rental-summary__header p { margin: 3px 0 0; color: var(--hp-muted); font-size: .68rem; }

    .rental-summary__hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin: 15px 16px;
        padding: 14px;
        border-radius: 12px;
        background: linear-gradient(135deg, var(--hp-accent-soft), var(--hp-surface-2));
        color: var(--hp-muted);
        font-size: .7rem;
    }

    .rental-summary__hero strong {
        max-width: 58%;
        overflow: hidden;
        color: var(--hp-ink);
        font-size: .75rem;
        text-align: right;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .rental-summary__details { padding: 0 18px 8px; }
    .rental-summary__row { display: flex; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px solid var(--hp-border); font-size: .72rem; }
    .rental-summary__row span { color: var(--hp-muted); }
    .rental-summary__row strong { max-width: 62%; overflow: hidden; color: var(--hp-ink); font-weight: 750; text-align: right; text-overflow: ellipsis; white-space: nowrap; }

    .rental-summary__total {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 12px;
        margin-top: 10px;
        padding: 17px 18px;
        background: var(--hp-primary);
        color: #fff;
    }

    .rental-summary__total span { font-size: .65rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; opacity: .9; }
    .rental-summary__total strong { font-size: 1.25rem; font-weight: 900; white-space: nowrap; }

    .rental-summary__checks { display: grid; gap: 9px; margin: 15px 18px 0; padding: 13px; border-radius: 11px; background: var(--hp-surface-2); }
    .rental-summary__checks div { display: flex; align-items: center; gap: 8px; color: var(--hp-muted); font-size: .69rem; }
    .rental-summary__checks i { color: var(--hp-border); }
    .rental-summary__checks div.is-ok { color: var(--hp-ink); }
    .rental-summary__checks div.is-ok i { color: var(--hp-success); }
    .rental-summary__secure { margin: 15px 18px 18px; color: var(--hp-muted); font-size: .66rem; text-align: center; }

    .rental-create-page .rental-progress {
        margin-bottom: 18px;
        padding: 8px;
        border-radius: 14px;
        background: var(--hp-surface-2);
        box-shadow: 0 6px 18px rgba(15, 23, 42, .04);
    }

    .rental-create-page .rental-progress__item { min-height: 56px; }
    .rental-create-page .rental-progress__item.is-active { background: var(--hp-accent-soft); box-shadow: none; }
    .rental-create-page .rental-progress__item.is-complete { color: var(--hp-success); }
    .rental-create-page .rental-progress__item.is-complete strong { color: var(--hp-ink); }

    html[data-hp-theme="dark"] .rental-summary,
    body.dark-mode .rental-summary { box-shadow: 0 14px 32px rgba(0, 0, 0, .22); }

    @media (max-width: 1100px) {
        .rental-workspace { grid-template-columns: minmax(0, 1fr) 285px; gap: 14px; }
        .rental-create-page .card-form > .card-body { padding-inline: 18px !important; }
    }

    @media (max-width: 991.98px) {
        .rental-workspace { grid-template-columns: 1fr; }
        .rental-summary { position: static; order: 2; }
        .rental-summary__details { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 18px; }
    }

    @media (max-width: 575.98px) {
        .rental-create-page .card-form > .card-header { padding-inline: 16px !important; }
        .rental-create-page .card-form > .card-body { padding: 14px 12px 16px !important; }
        .rental-summary__details { display: block; }
        .rental-summary__row strong { max-width: 56%; }
    }

    .rental-progress {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px;
        margin-bottom: 24px;
        padding: 8px;
        border: 1px solid var(--hp-border);
        border-radius: 14px;
        background: var(--hp-surface-2);
    }

    .rental-progress__item {
        display: flex;
        align-items: center;
        gap: 9px;
        min-width: 0;
        padding: 10px 11px;
        border: 1px solid transparent;
        border-radius: 10px;
        background: transparent;
        color: var(--hp-muted);
        cursor: pointer;
        text-align: left;
        transition: background-color var(--hp-motion), border-color var(--hp-motion), color var(--hp-motion), transform var(--hp-motion);
    }

    .rental-progress__item:hover { color: var(--hp-primary); transform: translateY(-1px); }
    .rental-progress__item.is-active { border-color: rgba(var(--hp-primary-rgb), .20); background: var(--hp-surface); color: var(--hp-primary); box-shadow: 0 5px 14px rgba(15, 23, 42, .06); }
    .rental-progress__item.is-complete .rental-progress__number { background: var(--hp-success); }
    .rental-progress__number { display: inline-flex; align-items: center; justify-content: center; flex: 0 0 28px; width: 28px; height: 28px; border-radius: 50%; background: var(--hp-border); color: var(--hp-muted); font-size: .72rem; font-weight: 800; }
    .rental-progress__item.is-active .rental-progress__number { background: var(--hp-primary); color: #fff; }
    .rental-progress__item strong, .rental-progress__item small { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .rental-progress__item strong { color: var(--hp-ink); font-size: .73rem; font-weight: 800; }
    .rental-progress__item.is-active strong { color: var(--hp-primary); }
    .rental-progress__item small { margin-top: 2px; color: var(--hp-muted); font-size: .62rem; }

    .rental-step { display: none; }
    .rental-step.is-active { display: block; animation: rental-step-in 180ms cubic-bezier(.23, 1, .32, 1); }
    .rental-step__intro { display: flex; align-items: flex-start; gap: 12px; margin: 0 0 20px; padding: 14px 16px; border: 1px solid rgba(var(--hp-primary-rgb), .16); border-radius: 12px; background: var(--hp-accent-soft); }
    .rental-step__intro i { margin-top: 2px; color: var(--hp-primary); }
    .rental-step__intro h4 { margin: 0; color: var(--hp-ink); font-size: .95rem; font-weight: 800; }
    .rental-step__intro p { margin: 4px 0 0; color: var(--hp-muted); font-size: .74rem; }
    .rental-step__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px 22px; }
    .rental-step__grid > .form-group { margin-bottom: 0 !important; }
    .rental-step__field { padding: 16px; border: 1px solid var(--hp-border); border-radius: 12px; background: var(--hp-surface); }
    .rental-step__field .form-group:last-child { margin-bottom: 0 !important; }
    .rental-step .form-label { color: var(--hp-ink); font-size: .72rem; font-weight: 800; }
    .rental-step .form-label i { color: var(--hp-primary) !important; }
    .rental-step .form-control,
    .rental-step .select2-selection--single { min-height: 42px; border-color: var(--hp-border) !important; border-radius: 10px !important; background: var(--hp-control-bg) !important; color: var(--hp-ink) !important; box-shadow: none; }
    .rental-step .form-control:focus { border-color: var(--hp-primary) !important; box-shadow: var(--hp-focus) !important; }
    .rental-step .input-group-text { border-color: var(--hp-border); background: var(--hp-surface-2); color: var(--hp-muted); }
    .rental-step .selected-movie-card { min-height: 88px; border-color: var(--hp-border) !important; border-radius: 12px !important; background: var(--hp-surface-2) !important; }
    .rental-step .selected-movie-card h6 { color: var(--hp-ink); font-size: .8rem; }
    .rental-step .loyalty-box { margin-top: 14px !important; border: 1px solid rgba(var(--hp-warning-rgb), .24) !important; border-radius: 12px !important; background: var(--hp-warning-soft) !important; }
    .rental-step .promo-box { border: 1px solid var(--hp-border) !important; border-radius: 12px !important; background: var(--hp-surface-2) !important; }
    .rental-step .search-results { border-color: var(--hp-border); border-radius: 10px; background: var(--hp-surface); box-shadow: 0 15px 28px rgba(15, 23, 42, .12); }
    .rental-step .search-results a { color: var(--hp-ink); border-color: var(--hp-border); }
    .rental-step .search-results a:hover { background: var(--hp-accent-soft); }

    .rental-review { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .rental-review__item { min-height: 78px; padding: 14px; border: 1px solid var(--hp-border); border-radius: 12px; background: var(--hp-surface-2); }
    .rental-review__item--wide { grid-column: 1 / -1; }
    .rental-review__label { display: block; margin-bottom: 6px; color: var(--hp-muted); font-size: .62rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
    .rental-review__value { display: block; color: var(--hp-ink); font-size: .82rem; font-weight: 750; }
    .rental-review__value.is-total { color: var(--hp-primary); font-size: 1.2rem; font-variant-numeric: tabular-nums; }
    .rental-wizard-actions { align-items: center; gap: 8px; }
    .rental-wizard-actions > [hidden] { display: none !important; }
    .rental-wizard-actions .btn { min-height: 42px; border-radius: 10px; font-size: .76rem; font-weight: 800; }
    .rental-wizard-actions #wizard-next,
    .rental-wizard-actions #btn-submit { min-width: 150px; }
    .rental-wizard-actions #btn-submit[hidden] { display: none !important; }

    @keyframes rental-step-in { from { opacity: .35; transform: translateY(4px); } to { opacity: 1; transform: translateY(0); } }

    html[data-hp-theme="dark"] .rental-step__field,
    html[data-hp-theme="dark"] .rental-review__item,
    body.dark-mode .rental-step__field,
    body.dark-mode .rental-review__item { background: var(--hp-surface-2); }

    @media (max-width: 767.98px) {
        .rental-progress { gap: 4px; padding: 5px; }
        .rental-progress__item { justify-content: center; padding: 8px 4px; }
        .rental-progress__item > span:last-child { display: none; }
        .rental-progress__number { width: 30px; height: 30px; flex-basis: 30px; }
        .rental-step__grid, .rental-review { grid-template-columns: 1fr; }
        .rental-review__item--wide { grid-column: auto; }
        .rental-wizard-actions { align-items: stretch; }
        .rental-wizard-actions .btn { width: 100%; margin: 0 !important; }
    }

    .rental-step__dni {
        margin-bottom: 18px;
    }

    .rental-step__dni .card-search {
        margin: 0;
        border: 1px solid rgba(var(--hp-primary-rgb), .18) !important;
        border-radius: 14px !important;
        background: var(--hp-surface) !important;
        box-shadow: none !important;
    }

    .rental-step__dni .card-body { padding: 18px !important; }
    .rental-step__dni .card-title { color: var(--hp-ink) !important; font-size: .92rem; font-weight: 800; }
    .rental-step__dni .card-title i { color: var(--hp-primary) !important; }
    .rental-step__dni .input-group { flex-wrap: nowrap; }
    .rental-step__dni .input-group-text { border-color: var(--hp-border); background: var(--hp-surface-2) !important; color: var(--hp-primary); }
    .rental-step__dni input#dni { min-height: 42px; height: 42px !important; border-color: var(--hp-border); background: var(--hp-control-bg); color: var(--hp-ink); }
    .rental-step__dni #dni-search-submit { height: 42px !important; border-radius: 0 10px 10px 0; font-size: .76rem; font-weight: 800; }
    .rental-step__dni small { color: var(--hp-muted) !important; font-size: .7rem; }
    .rental-step__dni .alert { margin-top: 14px !important; border: 1px solid var(--hp-border); border-radius: 10px; }

    @media (max-width: 575.98px) {
        .rental-step__dni .input-group { flex-wrap: wrap; }
        .rental-step__dni .input-group-prepend { display: none; }
        .rental-step__dni input#dni { flex: 1 1 100%; width: 100%; border-radius: 10px !important; margin-bottom: 8px; }
        .rental-step__dni .input-group-append { width: 100%; }
        .rental-step__dni #dni-search-submit { width: 100%; border-radius: 10px; }
    }

    /* Densidad compacta: el cliente es el foco y la fidelización queda como apoyo. */
    .rental-create-page .card-form > .card-header { min-height: 60px; padding-block: 11px !important; }
    .rental-create-page .card-form > .card-body { padding: 16px 18px 18px !important; }
    .rental-create-page .rental-progress { padding: 6px; margin-bottom: 14px; }
    .rental-create-page .rental-progress__item { min-height: 48px; padding: 7px 9px; gap: 8px; }
    .rental-create-page .rental-progress__number { width: 24px; height: 24px; flex-basis: 24px; font-size: .65rem; }
    .rental-create-page .rental-progress__item strong { font-size: .68rem; }
    .rental-create-page .rental-progress__item small { font-size: .56rem; }
    .rental-step__intro { margin-bottom: 12px; padding: 10px 12px; gap: 9px; }
    .rental-step__intro h4 { font-size: .86rem; }
    .rental-step__intro p { margin-top: 2px; font-size: .68rem; }
    .rental-step__grid { gap: 12px 16px; }
    .rental-step[data-wizard-step="1"] .rental-step__grid { grid-template-columns: 1fr; }
    .rental-step__field { padding: 12px; border-radius: 10px; }
    .rental-step .form-label { font-size: .67rem; }
    .rental-step .form-control,
    .rental-step .select2-selection--single { min-height: 38px; }
    .rental-step .selected-movie-card { min-height: 72px; }
    .rental-step__dni { margin-bottom: 12px; }
    .rental-step__dni .card-body { padding: 13px !important; }
    .rental-step__dni .card-title { margin-bottom: 9px !important; font-size: .82rem; }
    .rental-step__dni input#dni,
    .rental-step__dni #dni-search-submit { height: 38px !important; min-height: 38px; }
    .rental-wizard-actions { margin-top: 16px !important; padding-top: 12px !important; border-top: 0 !important; }
    .rental-wizard-actions .btn { min-height: 38px; font-size: .7rem; }
    .rental-summary__header { padding: 14px 15px 12px; }
    .rental-summary__header h4 { font-size: .84rem; }
    .rental-summary__header p { font-size: .63rem; }
    .rental-summary__hero { margin: 11px 12px; padding: 11px 12px; }
    .rental-summary__details { padding: 0 14px 5px; }
    .rental-summary__row { padding: 7px 0; font-size: .67rem; }
    .rental-summary__loyalty-slot #loyalty-box {
        margin: 10px 14px 12px !important;
        padding: 10px 11px !important;
        border: 1px solid rgba(var(--hp-warning-rgb), .32) !important;
        border-radius: 10px !important;
        background: var(--hp-warning-soft) !important;
        box-shadow: none !important;
    }
    .rental-summary__loyalty-slot #loyalty-box .form-label { font-size: .67rem; }
    .rental-summary__loyalty-slot #loyalty-box #loyalty-hint { font-size: .62rem; line-height: 1.35; }
    .rental-summary__loyalty-slot #loyalty-box .row.text-center { margin-top: 8px !important; }
    .rental-summary__loyalty-slot #loyalty-box .row.text-center .small { font-size: .57rem !important; }
    .rental-summary__loyalty-slot #loyalty-box #loyalty-paid-visits,
    .rental-summary__loyalty-slot #loyalty-box #loyalty-available-rewards,
    .rental-summary__loyalty-slot #loyalty-box #loyalty-visits-left { font-size: .95rem !important; }
    .rental-summary__loyalty-slot #loyalty-box .custom-control { margin-top: 8px !important; }
    .rental-summary__loyalty-slot #loyalty-box .custom-control-label { font-size: .64rem; }
    .rental-summary__total { padding: 13px 14px; }
    .rental-summary__total span { font-size: .58rem; }
    .rental-summary__total strong { font-size: 1.08rem; }
    .rental-summary__checks { gap: 7px; margin: 11px 14px 0; padding: 11px; }
    .rental-summary__checks div { font-size: .64rem; }
    .rental-summary__secure { margin: 11px 14px 14px; font-size: .6rem; }

    @media (max-width: 575.98px) {
        .rental-create-page .rental-progress__item { padding-inline: 4px; }
        .rental-create-page .rental-progress__item > span:last-child { display: none; }
        .rental-create-page .rental-progress__number { width: 26px; height: 26px; flex-basis: 26px; }
    }

    /* Acción junto al paso activo: evita que el resumen lateral empuje los botones hacia abajo. */
    .rental-workspace__main { min-width: 0; }
    .rental-workspace__main .rental-wizard-actions {
        display: flex !important;
        justify-content: flex-end;
        align-items: center;
        gap: 8px;
        margin: 12px 0 0 !important;
        padding: 0 !important;
        border: 0 !important;
    }
    .rental-workspace__main .rental-wizard-actions .btn {
        min-width: 104px;
        min-height: 38px;
        margin: 0 !important;
        border-radius: 9px;
        font-size: .7rem;
    }
    .rental-workspace__main .rental-wizard-actions #wizard-next,
    .rental-workspace__main .rental-wizard-actions #btn-submit { min-width: 128px; }

    /* Select2 y horas: controles del mismo tamaño, con foco y flecha más limpios. */
    .rental-step .select2-container { width: 100% !important; }
    .rental-step .select2-container--classic .select2-selection--single,
    .rental-step .select2-container--default .select2-selection--single {
        height: 38px;
        padding: 0 34px 0 11px;
        border: 1px solid var(--hp-border) !important;
        border-radius: 10px !important;
        background: var(--hp-control-bg) !important;
        box-shadow: none !important;
    }
    .rental-step .select2-container--classic .select2-selection--single .select2-selection__rendered,
    .rental-step .select2-container--default .select2-selection--single .select2-selection__rendered {
        padding: 0;
        color: var(--hp-ink) !important;
        line-height: 36px;
        font-size: .75rem;
    }
    .rental-step .select2-container--classic .select2-selection--single .select2-selection__arrow,
    .rental-step .select2-container--default .select2-selection--single .select2-selection__arrow {
        top: 0;
        right: 8px;
        width: 22px;
        height: 36px;
        border: 0 !important;
        background: transparent !important;
    }
    .rental-step .select2-container--classic .select2-selection--single .select2-selection__arrow b,
    .rental-step .select2-container--default .select2-selection--single .select2-selection__arrow b {
        border-top-color: var(--hp-muted) !important;
    }
    .rental-step .select2-container--classic.select2-container--open .select2-selection--single,
    .rental-step .select2-container--default.select2-container--open .select2-selection--single {
        border-color: var(--hp-primary) !important;
        box-shadow: var(--hp-focus) !important;
    }
    .rental-step .select2-dropdown {
        overflow: hidden;
        border: 1px solid var(--hp-border) !important;
        border-radius: 10px !important;
        background: var(--hp-surface) !important;
        box-shadow: 0 12px 24px rgba(15, 23, 42, .12);
    }
    .rental-step .select2-results__option { padding: 9px 11px; color: var(--hp-ink); font-size: .74rem; }
    .rental-step .select2-results__option--highlighted[aria-selected] { background: var(--hp-primary) !important; color: #fff !important; }
    .hp-time-picker { position: relative; z-index: 5; }
    .hp-time-trigger {
        width: 100%;
        min-height: 42px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 9px 12px;
        border: 1px solid var(--hp-control-border);
        border-radius: 10px;
        background: var(--hp-control-bg);
        color: var(--hp-ink);
        cursor: pointer;
        font-size: .76rem;
        font-weight: 700;
        text-align: left;
        transition: border-color var(--hp-motion), box-shadow var(--hp-motion), background-color var(--hp-motion);
    }
    .hp-time-trigger:hover { border-color: rgba(var(--hp-primary-rgb), .42); background: var(--hp-surface); }
    .hp-time-trigger:focus-visible,
    .hp-time-trigger[aria-expanded="true"] { border-color: var(--hp-primary); box-shadow: var(--hp-focus); outline: 0; }
    .hp-time-trigger .hp-time-value { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .hp-time-trigger .hp-time-value.is-empty { color: var(--hp-muted); font-weight: 600; }
    .hp-time-trigger > i { flex: 0 0 auto; color: var(--hp-primary); font-size: .86rem; }
    .hp-time-trigger:disabled { cursor: not-allowed; opacity: .8; }
    .hp-time-trigger:disabled:hover { border-color: var(--hp-control-border); background: var(--hp-control-bg); }
    .hp-time-menu {
        position: absolute;
        z-index: 50;
        top: calc(100% + 7px);
        left: 0;
        width: min(100%, 330px);
        padding: 12px;
        border: 1px solid var(--hp-border);
        border-radius: 12px;
        background: var(--hp-surface);
        box-shadow: 0 16px 32px rgba(15, 23, 42, .16);
    }
    .hp-time-menu[hidden] { display: none !important; }
    .hp-time-menu__heading { margin-bottom: 9px; color: var(--hp-ink); font-size: .69rem; font-weight: 800; }
    .hp-time-menu__fields { display: grid; grid-template-columns: 1fr 1fr 1.15fr; gap: 7px; }
    .hp-time-select {
        width: 100%;
        min-height: 36px;
        padding: 7px 8px;
        border: 1px solid var(--hp-control-border);
        border-radius: 8px;
        background: var(--hp-control-bg);
        color: var(--hp-ink);
        font-size: .72rem;
        font-weight: 700;
    }
    .hp-time-select:focus { border-color: var(--hp-primary); box-shadow: var(--hp-focus); outline: 0; }
    .hp-time-apply {
        width: 100%;
        min-height: 36px;
        margin-top: 9px;
        border: 1px solid var(--hp-primary);
        border-radius: 8px;
        background: var(--hp-primary);
        color: #fff;
        cursor: pointer;
        font-size: .7rem;
        font-weight: 800;
    }
    .hp-time-apply:hover { background: var(--hp-primary-dark); }

    html[data-hp-theme="dark"] .hp-time-select,
    body.dark-mode .hp-time-select { color-scheme: dark; }

    /* Botón "Ahora" junto a la hora de entrada */
    .rental-create-page .hp-time-now {
        display: inline-flex;
        align-items: center;
        min-height: 24px;
        padding: 2px 9px;
        border: 1px solid rgba(var(--hp-primary-rgb), .3);
        border-radius: 999px;
        background: rgba(var(--hp-primary-rgb), .08);
        color: var(--hp-primary);
        font-size: .68rem;
        font-weight: 800;
        cursor: pointer;
    }
    .rental-create-page .hp-time-now:hover { background: rgba(var(--hp-primary-rgb), .16); }
</style>
@endpush

@section('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    $(document).ready(function() {
        // Inicializar Select2
        $('.select2').select2({
            placeholder: "Seleccione una sala",
            allowClear: true,
            theme: "default",
            minimumResultsForSearch: Infinity,
            width: '100%'
        });

        // Selector de hora propio: evita el desplegable nativo distinto en cada navegador.
        function formatTimeLabel(value) {
            if (!value || !/^\d{2}:\d{2}$/.test(value)) return '';
            var parts = value.split(':');
            var hour = parseInt(parts[0], 10);
            var minute = parts[1];
            var period = hour >= 12 ? 'p. m.' : 'a. m.';
            var hour12 = hour % 12 || 12;
            return String(hour12).padStart(2, '0') + ':' + minute + ' ' + period;
        }

        function closeTimeMenus() {
            $('.hp-time-menu').prop('hidden', true);
            $('.hp-time-trigger[aria-expanded="true"]').attr('aria-expanded', 'false');
        }

        $('.hp-time-picker').each(function() {
            var $picker = $(this);
            var targetId = $picker.data('target');
            var $hidden = $('#' + targetId);
            var $trigger = $picker.find('.hp-time-trigger');
            var $menu = $picker.find('.hp-time-menu');
            var $value = $picker.find('.hp-time-value');
            var isReadonly = String($picker.data('readonly')) === 'true';

            function fillOptions() {
                var hours = '';
                var minutes = '';
                for (var hour = 1; hour <= 12; hour++) {
                    var hourValue = String(hour).padStart(2, '0');
                    hours += '<option value="' + hourValue + '">' + hourValue + '</option>';
                }
                for (var minute = 0; minute <= 59; minute++) {
                    var minuteValue = String(minute).padStart(2, '0');
                    minutes += '<option value="' + minuteValue + '">' + minuteValue + '</option>';
                }
                $picker.find('.hp-time-hour').html(hours);
                $picker.find('.hp-time-minute').html(minutes);
            }

            function syncSelectsFromValue() {
                var value = $hidden.val() || '';
                var parts = value.split(':');
                var hour = parseInt(parts[0], 10);
                var minute = parseInt(parts[1], 10);
                if (isNaN(hour) || isNaN(minute)) {
                    hour = 12;
                    minute = 0;
                }
                $picker.find('.hp-time-hour').val(String(hour % 12 || 12).padStart(2, '0'));
                $picker.find('.hp-time-minute').val(String(minute).padStart(2, '0'));
                $picker.find('.hp-time-period').val(hour >= 12 ? 'PM' : 'AM');
            }

            function syncLabel() {
                var label = formatTimeLabel($hidden.val());
                $value.text(label || (isReadonly ? 'Se calcula automáticamente' : 'Selecciona la hora'));
                $value.toggleClass('is-empty', !label);
            }

            fillOptions();
            syncSelectsFromValue();
            syncLabel();

            $hidden.on('input.hpTime change.hpTime', syncLabel);

            if (!isReadonly) {
                $trigger.on('click', function() {
                    closeTimeMenus();
                    syncSelectsFromValue();
                    $menu.prop('hidden', false);
                    $trigger.attr('aria-expanded', 'true');
                });
                $picker.find('.hp-time-apply').on('click', function() {
                    var hour = parseInt($picker.find('.hp-time-hour').val(), 10);
                    var minute = parseInt($picker.find('.hp-time-minute').val(), 10);
                    var period = $picker.find('.hp-time-period').val();
                    var hour24 = period === 'PM' ? (hour === 12 ? 12 : hour + 12) : (hour === 12 ? 0 : hour);
                    var nextValue = String(hour24).padStart(2, '0') + ':' + String(minute).padStart(2, '0');
                    $hidden.val(nextValue).trigger('input').trigger('change');
                    closeTimeMenus();
                });
            }
        });

        $(document).off('click.hpTimePicker').on('click.hpTimePicker', function(event) {
            if (!$(event.target).closest('.hp-time-picker').length) closeTimeMenus();
        }).off('keydown.hpTimePicker').on('keydown.hpTimePicker', function(event) {
            if (event.key === 'Escape') closeTimeMenus();
        });

        // Escapa texto antes de insertarlo como HTML (títulos/nombres vienen de la BD)
        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, function(ch) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
            });
        }

        // Función para buscar películas
        let movieSearchTimer = null;
        let movieSearchRequest = null;
        $('#pelicula_search').on('input', function() {
            var searchTerm = $(this).val().trim();
            $('#search-results').hide();

            // Si el texto ya no coincide con la película elegida, se descarta la selección
            if ($('#pelicula_id').val() && searchTerm !== $('#movie-title').text().trim()) {
                $('#pelicula_id').val('').trigger('change');
                $('#duracion_pelicula').val('');
                $('#selected-movie').addClass('d-none');
                $('#hora_salida').val('').trigger('input').trigger('change');
            }

            clearTimeout(movieSearchTimer);
            if (searchTerm.length < 2) return;

            movieSearchTimer = setTimeout(function() {
                if (movieSearchRequest) movieSearchRequest.abort();
                movieSearchRequest = $.ajax({
                    url: '{{ route('peliculas.search') }}',
                    method: 'GET',
                    data: { term: searchTerm },
                    success: function(response) {
                        const $results = $('#search-results').empty();
                        const peliculas = response.peliculas || [];

                        if (peliculas.length > 0) {
                            peliculas.forEach(function(pelicula) {
                                const imagen = pelicula.imagen ? escapeHtml(pelicula.imagen) : '';
                                $results.append(
                                    '<a href="#" class="d-flex align-items-center" ' +
                                    'data-id="' + escapeHtml(pelicula.id) + '" ' +
                                    'data-title="' + escapeHtml(pelicula.titulo) + '" ' +
                                    'data-duracion="' + escapeHtml(pelicula.duracion) + '" ' +
                                    'data-imagen="' + imagen + '">' +
                                    (imagen ? '<img src="/storage/' + imagen + '" class="rounded mr-3" width="35" height="50" style="object-fit: cover;" alt="">' :
                                    '<div class="rounded mr-3 bg-light d-flex align-items-center justify-content-center" style="width: 35px; height: 50px;"><i class="fas fa-film text-muted"></i></div>') +
                                    '<div>' +
                                    '<div class="font-weight-medium">' + escapeHtml(pelicula.titulo) + '</div>' +
                                    '<div class="text-muted small">' + escapeHtml(pelicula.duracion || '—') + ' min</div>' +
                                    '</div></a>'
                                );
                            });
                        } else {
                            $results.append(
                                '<div class="py-3 text-center text-muted">' +
                                '<i class="fas fa-search mb-2"></i>' +
                                '<p class="mb-0 small">No hay películas disponibles con ese título</p>' +
                                '</div>'
                            );
                        }
                        $results.show();
                    },
                    error: function(xhr, status) {
                        if (status !== 'abort') console.error('Error al buscar películas');
                    }
                });
            }, 250);
        });

        // Seleccionar una película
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
            
            // Mostrar tarjeta de película seleccionada
            $('#movie-title').text(title);
            $('#movie-duration').text(duracion);
            
            if (imagen) {
                $('#movie-poster').html('<img src="/storage/' + imagen + '" class="img-fluid rounded" style="width: 50px; height: 70px; object-fit: cover;">');
            } else {
                $('#movie-poster').html('<i class="fas fa-film text-muted fa-2x"></i>');
            }
            
            $('#selected-movie').removeClass('d-none');
            $('#pelicula_id').trigger('change');

            // Calcular hora de salida si ya hay hora de entrada
            if ($('#hora_entrada').val()) {
                calcularHoraSalida();
            }
        });

        // Botón "Ahora": usa la hora exacta del local, aunque la computadora esté en otra zona horaria
        $('#hora-entrada-ahora').on('click', function() {
            const value = new Intl.DateTimeFormat('en-GB', {
                timeZone: @json(config('app.timezone')),
                hour: '2-digit',
                minute: '2-digit',
                hourCycle: 'h23'
            }).format(new Date());
            $('#hora_entrada').val(value).trigger('input').trigger('change');
        });

        // Cuando cambia la hora de entrada
        $('#hora_entrada').on('change', function() {
            if ($('#duracion_pelicula').val()) {
                calcularHoraSalida();
            }
        });

        // Función para calcular hora de salida
        function calcularHoraSalida() {
            var horaEntrada = $('#hora_entrada').val();
            var duracion = $('#duracion_pelicula').val();
            
            if (!horaEntrada || !duracion) return;
            
            // Convertir hora de entrada a minutos desde medianoche
            var partesHora = horaEntrada.split(':');
            var horas = parseInt(partesHora[0]);
            var minutos = parseInt(partesHora[1]);
            var totalMinutos = horas * 60 + minutos;
            
            // Sumar la duración de la película
            totalMinutos += parseInt(duracion);
            
            // Convertir de vuelta a formato HH:MM
            var horasSalida = Math.floor(totalMinutos / 60) % 24;
            var minutosSalida = totalMinutos % 60;
            
            // Formatear con ceros a la izquierda
            var horaSalida = 
                (horasSalida < 10 ? '0' + horasSalida : horasSalida) + ':' + 
                (minutosSalida < 10 ? '0' + minutosSalida : minutosSalida);
            
            $('#hora_salida').val(horaSalida).trigger('input').trigger('change');
            $('#hora-salida-nota').text(
                totalMinutos >= 1440
                    ? 'Termina al día siguiente (' + parseInt(duracion, 10) + ' min).'
                    : 'Según la duración de la película (' + parseInt(duracion, 10) + ' min).'
            );
        }

        // Cerrar resultados al hacer clic fuera
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#pelicula_search, #search-results').length) {
                $('#search-results').hide();
            }
            if (!$(e.target).closest('#cliente, #client-search-results').length) {
                $('#client-search-results').hide();
            }
        });

        // =============== OPCIÓN CUMPLEAÑOS ===============
        // Si se marca, pone precio 0 y lo bloquea; si se quita, restaura precio anterior.
        $('#cliente').on('input', function() {
            const term = $(this).val().trim();

            $('#cliente_id').val('');
            $('#cliente_dni').val('');
            $('#cliente-hint').text('Escribe nombre o DNI para reutilizar un cliente guardado sin gastar consultas externas.');
            renderLoyaltyState(null);

            if (term.length < 2) {
                $('#client-search-results').hide().empty();
                return;
            }

            $.ajax({
                url: '{{ route('clientes.search') }}',
                method: 'GET',
                data: { q: term, limit: 8 },
                success: function(response) {
                    const results = response.data || [];
                    const container = $('#client-search-results');
                    container.empty();

                    if (!results.length) {
                        container.append('<div class="py-3 text-center text-muted"><i class="fas fa-user-slash mb-2"></i><p class="mb-0 small">No hay coincidencias en tu base local</p></div>').show();
                        return;
                    }

                    results.forEach(function(cliente) {
                        const loyalty = cliente.loyalty || {};
                        container.append(
                            '<a href="#" class="d-flex align-items-start client-result" ' +
                            'data-id="' + cliente.id + '" ' +
                            'data-dni="' + escapeHtml(cliente.dni || '') + '" ' +
                            'data-name="' + escapeHtml(cliente.nombre_completo) + '" ' +
                            'data-birth="' + escapeHtml(cliente.fecha_nacimiento || '') + '" ' +
                            'data-loyalty-paid="' + (loyalty.paid_visits || 0) + '" ' +
                            'data-loyalty-available="' + (loyalty.available_rewards || 0) + '" ' +
                            'data-loyalty-left="' + (loyalty.visits_to_next_reward || 5) + '" ' +
                            'data-loyalty-required="' + (loyalty.required_visits || 5) + '" ' +
                            'data-loyalty-earned="' + (loyalty.earned_rewards || 0) + '" ' +
                            'data-loyalty-used="' + (loyalty.free_visits_used || 0) + '" ' +
                            'data-loyalty-can-redeem="' + (loyalty.can_redeem ? 1 : 0) + '">' +
                            '<div><div class="font-weight-medium">' + escapeHtml(cliente.nombre_completo) + '</div>' +
                            '<div class="text-muted small">' + (cliente.dni ? ('DNI ' + escapeHtml(cliente.dni)) : 'Sin DNI') + '</div>' +
                            (loyalty.can_redeem
                                ? '<div class="small text-success font-weight-bold mt-1"><i class="fas fa-gift mr-1"></i>Visita gratis disponible</div>'
                                : '') +
                            '</div></a>'
                        );
                    });

                    container.show();
                },
                error: function() {
                    $('#client-search-results').hide().empty();
                }
            });
        });

        $('#client-search-results').on('click', '.client-result', function(e) {
            e.preventDefault();

            const id = $(this).data('id');
            const dni = $(this).data('dni');
            const name = $(this).data('name');
            const birth = $(this).data('birth');

            $('#cliente').val(name);
            $('#cliente_id').val(id);
            $('#cliente_dni').val(dni || '');
            $('#fecha_nacimiento').val(birth || '');
            if (dni) {
                $('#dni').val(dni);
            }
            $('#cliente-hint').text('Cliente encontrado en tu base local. Ya no necesitas volver a consultar datos externos.');
            $('#client-search-results').hide().empty();
            renderLoyaltyState(loyaltyStateFromElement($(this)));
        });

        const $chkCumple = $('#is_cumple');
        const $precioInput = $('#precio'); // campo oculto (valor que se envía)
        const $precioDisplay = $('#precio_display'); // campo visible
        const $useLoyaltyReward = $('#use_loyalty_reward');
        const $loyaltyBox = $('#loyalty-box');
        const $loyaltyHint = $('#loyalty-hint');
        const $loyaltyBadge = $('#loyalty-badge');
        const $loyaltyPaidVisits = $('#loyalty-paid-visits');
        const $loyaltyAvailableRewards = $('#loyalty-available-rewards');
        const $loyaltyVisitsLeft = $('#loyalty-visits-left');
        const initialLoyaltyState = @json($selectedClienteLoyalty ?? null);
        let currentLoyaltyState = null;
        let precioOriginal = parseFloat($precioInput.val() || 0) || 0;
        
        // Obtener la fecha de nacimiento del campo oculto al cargar la página
        
        // Función para sincronizar precio (oculto + visible)
        function setPrecio(value, readonly = false) {
            // value puede venir como string o número
            let num = parseFloat(value);
            if (isNaN(num)) num = 0;
            const formatted = num.toFixed(2);
            $precioInput.val(formatted); // valor real enviado al servidor
            // Display: si es exactamente 0.00 mostramos "00" (requerimiento)
            $precioDisplay.val(formatted === '0.00' ? '00' : formatted);
            $precioDisplay.prop('readonly', readonly);
            // small visual cue
            if (readonly) {
                $precioDisplay.addClass('text-muted');
            } else {
                $precioDisplay.removeClass('text-muted');
            }
        }

        function buildEmptyLoyaltyState() {
            return {
                has_client: false,
                required_visits: 5,
                paid_visits: 0,
                earned_rewards: 0,
                free_visits_used: 0,
                available_rewards: 0,
                cycle_progress: 0,
                visits_to_next_reward: 5,
                can_redeem: false,
                summary: 'Selecciona un cliente guardado para revisar su fidelizacion.'
            };
        }

        function normalizeLoyaltyState(state) {
            if (!state || !state.has_client) {
                return buildEmptyLoyaltyState();
            }

            return {
                has_client: true,
                required_visits: parseInt(state.required_visits || 5, 10),
                paid_visits: parseInt(state.paid_visits || 0, 10),
                earned_rewards: parseInt(state.earned_rewards || 0, 10),
                free_visits_used: parseInt(state.free_visits_used || 0, 10),
                available_rewards: parseInt(state.available_rewards || 0, 10),
                cycle_progress: parseInt(state.cycle_progress || 0, 10),
                visits_to_next_reward: parseInt(state.visits_to_next_reward || 5, 10),
                can_redeem: !!state.can_redeem,
                summary: state.summary || ''
            };
        }

        function loyaltyStateFromElement($element) {
            const canRedeem = String($element.data('loyalty-can-redeem')) === '1';
            const requiredVisits = parseInt($element.data('loyalty-required') || 5, 10);
            const paidVisits = parseInt($element.data('loyalty-paid') || 0, 10);
            const visitsToNext = parseInt($element.data('loyalty-left') || 5, 10);

            return normalizeLoyaltyState({
                has_client: true,
                required_visits: requiredVisits,
                paid_visits: paidVisits,
                earned_rewards: parseInt($element.data('loyalty-earned') || 0, 10),
                free_visits_used: parseInt($element.data('loyalty-used') || 0, 10),
                available_rewards: parseInt($element.data('loyalty-available') || 0, 10),
                cycle_progress: canRedeem ? requiredVisits : (paidVisits % requiredVisits),
                visits_to_next_reward: visitsToNext,
                can_redeem: canRedeem,
                summary: canRedeem
                    ? 'Este cliente ya tiene una visita gratis disponible.'
                    : 'Le faltan ' + visitsToNext + ' visita(s) pagada(s) para su proxima cortesia.'
            });
        }

        function renderLoyaltyState(state) {
            const loyaltyState = normalizeLoyaltyState(state);
            currentLoyaltyState = loyaltyState;

            $loyaltyPaidVisits.text(loyaltyState.paid_visits);
            $loyaltyAvailableRewards.text(loyaltyState.available_rewards);
            $loyaltyVisitsLeft.text(loyaltyState.available_rewards > 0 ? 0 : loyaltyState.visits_to_next_reward);
            $loyaltyHint.text(loyaltyState.summary);

            $loyaltyBox.toggleClass('is-ready', loyaltyState.can_redeem);
            $loyaltyBox.toggleClass('is-empty', !loyaltyState.has_client);

            if (loyaltyState.can_redeem) {
                $loyaltyBadge
                    .text(loyaltyState.available_rewards + ' gratis disponible(s)')
                    .removeClass('badge-light badge-warning')
                    .addClass('badge-success');
                $useLoyaltyReward.prop('disabled', false);
            } else {
                $loyaltyBadge
                    .text(loyaltyState.has_client ? 'Acumulando visitas' : 'Sin premio')
                    .removeClass('badge-success')
                    .addClass(loyaltyState.has_client ? 'badge-warning' : 'badge-light');
                $useLoyaltyReward.prop('disabled', true);
            }

            if (!loyaltyState.can_redeem) {
                $useLoyaltyReward.prop('checked', false);
            }
        }

        // Inicializar display al cargar (si viene viejo valor)
        if ($precioInput.val() === '' || $precioInput.val() === '0' || $precioInput.val() === '0.00') {
            $precioDisplay.val('00');
        } else {
            // asegurar formato con 2 decimales
            const p = parseFloat($precioInput.val() || 0) || 0;
            $precioInput.val(p.toFixed(2));
            $precioDisplay.val(p.toFixed(2));
        }

        renderLoyaltyState(initialLoyaltyState);

        // Al volver con errores y cumpleaños marcado, mantener el precio bloqueado en 0
        if ($chkCumple.is(':checked')) {
            precioOriginal = parseFloat($('#promotion_base_amount').val()) || precioOriginal;
            setPrecio(0, true);
        }

        if ($useLoyaltyReward.is(':checked') && !$useLoyaltyReward.prop('disabled')) {
            precioOriginal = parseFloat($precioInput.val() || 0) || 0;
            setPrecio(0, true);
            $loyaltyHint.text('La visita gratis se aplicara al guardar este servicio.');
        }

        // Si tu app actualiza precio dinámicamente (al seleccionar sala), actualiza precioOriginal cuando cambie sala
        $('#sala_id').on('change', function() {
            // pequeño timeout para permitir que otros handlers calculen precio antes
            setTimeout(function() {
                if (!$chkCumple.is(':checked') && !$useLoyaltyReward.is(':checked')) {
                    precioOriginal = parseFloat($precioInput.val() || 0) || 0;
                }
            }, 120);
        });

        // Mostrar "00" como placeholder-behavior: borrar al focus si está en '00'
        $precioDisplay.on('focus', function() {
            if ($precioDisplay.val() === '00') {
                $precioDisplay.val('');
            }
        });

        // Al perder foco: normalizar y guardar en hidden
        $precioDisplay.on('blur', function() {
            const raw = $precioDisplay.val().trim();
            if (raw === '') {
                setPrecio(0, $precioDisplay.prop('readonly'));
                return;
            }
            const normalized = raw.replace(',', '.').replace(/[^0-9.]/g, '');
            const parsed = parseFloat(normalized);
            if (isNaN(parsed)) {
                setPrecio(0, $precioDisplay.prop('readonly'));
            } else {
                setPrecio(parsed, $precioDisplay.prop('readonly'));
            }
        });

        // Si el usuario escribe, permitimos caracteres (no forzamos), el blur hará la limpieza/formato
        $precioDisplay.on('input', function() {
            // opcional: podrías bloquear letras aquí
        });

        $chkCumple.on('change', function() {
            if ($chkCumple.is(':checked')) {
                let birthDay = null;
                let birthMonth = null;
                const currentFechaNacimiento = $('#fecha_nacimiento').val();
                if (currentFechaNacimiento) {
                    const normalizedDate = currentFechaNacimiento.includes('/') ? currentFechaNacimiento : currentFechaNacimiento.split('-').reverse().join('/');
                    const parts = normalizedDate.split('/');
                    if (parts.length === 3) {
                        birthDay = parseInt(parts[0], 10);
                        birthMonth = parseInt(parts[1], 10); // Meses son 1-12
                    }
                }

                const today = new Date();
                const hasBirthDate = !!(birthDay && birthMonth);
                const isBirthdayToday = hasBirthDate && birthDay === today.getDate() && birthMonth === (today.getMonth() + 1);
                const birthLabel = hasBirthDate ? String(birthDay).padStart(2, '0') + '/' + String(birthMonth).padStart(2, '0') : '';

                // Guardar el precio actual antes de ajustar
                precioOriginal = parseFloat($precioInput.val() || 0) || 0;
                setPrecio(0, true);

                if (isBirthdayToday) {
                    Swal.fire({
                        icon: 'success',
                        title: '🎉 ¡Feliz cumpleaños!',
                        text: 'Hoy es su cumpleaños: este alquiler será gratuito.',
                        confirmButtonColor: '#00d474'
                    });
                } else if (hasBirthDate) {
                    // Sabemos su fecha y no es hoy: pedir confirmación antes de regalar el servicio
                    Swal.fire({
                        icon: 'warning',
                        title: 'Hoy no es su cumpleaños',
                        text: 'Según su ficha, cumple el ' + birthLabel + '. ¿Aplicar la cortesía de todos modos?',
                        showCancelButton: true,
                        confirmButtonText: 'Sí, aplicar',
                        cancelButtonText: 'No',
                        confirmButtonColor: '#ff9f10'
                    }).then(function(result) {
                        if (!result.isConfirmed) {
                            $chkCumple.prop('checked', false).trigger('change');
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'info',
                        title: '🎁 Cortesía de cumpleaños',
                        text: 'No hay fecha de nacimiento registrada para verificarlo. Se aplicará S/ 0.00; confirma con un documento del cliente.',
                        confirmButtonColor: '#00d474'
                    });
                }

            } else {
                // restaurar precio y desbloquear
                setPrecio(precioOriginal, false);
            }
        });
        // =============== FIN OPCIÓN CUMPLEAÑOS ===============

        // Validación de formulario
        const $promotionCode = $('#promotion_code');
        const $promotionBaseAmount = $('#promotion_base_amount');
        const $promotionFeedback = $('#promotion-feedback');
        const $promotionSummary = $('#promotion-summary');
        let couponState = null;

        function formatPromotionMoney(value) {
            const amount = parseFloat(value || 0) || 0;
            return 'S/ ' + amount.toFixed(2);
        }

        function showPromotionSummary(data) {
            $('#promotion-name').text(data.code + ' · ' + data.name);
            $('#promotion-original').text(formatPromotionMoney(data.original_amount));
            $('#promotion-discount').text('- ' + formatPromotionMoney(data.discount_amount));
            $('#promotion-final').text(formatPromotionMoney(data.final_amount));
            $promotionSummary.removeClass('d-none');
            $promotionFeedback
                .text('Codigo aplicado correctamente. Se respetara al guardar el servicio.')
                .removeClass('text-danger text-muted')
                .addClass('text-success');
        }

        function clearPromotionUi(resetInput = false, feedback = 'Cupon retirado. Puedes volver a intentarlo con otro codigo.') {
            couponState = null;
            $promotionSummary.addClass('d-none');

            if (resetInput) {
                $promotionCode.val('');
            }

            $promotionFeedback
                .text(feedback)
                .removeClass('text-success text-danger')
                .addClass('text-muted');

            if (!$chkCumple.is(':checked') && !$useLoyaltyReward.is(':checked')) {
                setPrecio(precioOriginal, false);
            }
        }

        function clearLoyaltyRewardUi(feedback = 'Se retiro la visita gratis.') {
            if ($useLoyaltyReward.is(':checked')) {
                $useLoyaltyReward.prop('checked', false);
            }

            if (!$chkCumple.is(':checked') && !couponState) {
                setPrecio(precioOriginal, false);
            }

            if (feedback) {
                const baseState = normalizeLoyaltyState(currentLoyaltyState);
                $loyaltyHint.text(baseState.has_client ? feedback : 'Selecciona un cliente guardado para revisar su fidelizacion.');
            }
        }

        $promotionBaseAmount.val((parseFloat($promotionBaseAmount.val() || $('#precio').val() || 0) || 0).toFixed(2));

        $('#apply-promotion-btn').on('click', function() {
            const code = $promotionCode.val().trim().toUpperCase();
            const amount = parseFloat($promotionBaseAmount.val() || $('#precio').val() || 0) || 0;

            if (!code) {
                Swal.fire({
                    icon: 'info',
                    title: 'Codigo requerido',
                    text: 'Ingresa el código promocional antes de aplicarlo.',
                    confirmButtonColor: '#00d474'
                });
                return;
            }

            if ($chkCumple.is(':checked')) {
                Swal.fire({
                    icon: 'warning',
                    title: 'No compatible',
                    text: 'La cortesia de cumpleanos no se puede combinar con cupones.',
                    confirmButtonColor: '#ff9f10'
                });
                return;
            }

            if ($useLoyaltyReward.is(':checked')) {
                Swal.fire({
                    icon: 'warning',
                    title: 'No compatible',
                    text: 'La visita gratis por fidelizacion no se puede combinar con cupones.',
                    confirmButtonColor: '#ff9f10'
                });
                return;
            }

            if (amount <= 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Monto invalido',
                    text: 'Primero define el precio base del servicio para aplicar el cupon.',
                    confirmButtonColor: '#ff9f10'
                });
                return;
            }

            $.ajax({
                url: '{{ route('promotions.validate') }}',
                method: 'GET',
                data: {
                    code: code,
                    applies_to: 'services',
                    amount: amount,
                    cliente_id: $('#cliente_id').val() || null,
                    cliente_dni: $('#cliente_dni').val() || $('#dni').val() || null
                },
                success: function(response) {
                    couponState = response.data;
                    precioOriginal = parseFloat(response.data.original_amount || amount) || amount;
                    $promotionBaseAmount.val(precioOriginal.toFixed(2));
                    $promotionCode.val(response.data.code);
                    setPrecio(response.data.final_amount, true);
                    showPromotionSummary(response.data);
                },
                error: function(xhr) {
                    const message = xhr.responseJSON?.message || 'No se pudo validar el código promocional.';
                    couponState = null;
                    $promotionSummary.addClass('d-none');
                    $promotionFeedback
                        .text(message)
                        .removeClass('text-success text-muted')
                        .addClass('text-danger');
                    Swal.fire({
                        icon: 'warning',
                        title: 'Cupon no valido',
                        text: message,
                        confirmButtonColor: '#ff9f10'
                    });
                }
            });
        });

        $('#clear-promotion-btn').on('click', function() {
            clearPromotionUi(true);
        });

        $useLoyaltyReward.on('change', function() {
            const loyaltyState = normalizeLoyaltyState(currentLoyaltyState);

            if (this.checked) {
                if ($chkCumple.is(':checked')) {
                    $(this).prop('checked', false);
                    Swal.fire({
                        icon: 'warning',
                        title: 'No compatible',
                        text: 'La visita gratis por fidelizacion no se puede combinar con cumpleanos.',
                        confirmButtonColor: '#ff9f10'
                    });
                    return;
                }

                if (couponState || $promotionCode.val().trim() !== '') {
                    $(this).prop('checked', false);
                    Swal.fire({
                        icon: 'warning',
                        title: 'No compatible',
                        text: 'La visita gratis por fidelizacion no se puede combinar con cupones.',
                        confirmButtonColor: '#ff9f10'
                    });
                    return;
                }

                if ($('#cliente_id').val() === '' || $useLoyaltyReward.prop('disabled')) {
                    $(this).prop('checked', false);
                    Swal.fire({
                        icon: 'info',
                        title: 'Cliente requerido',
                        text: 'Primero selecciona un cliente guardado con su ficha local.',
                        confirmButtonColor: '#00d474'
                    });
                    return;
                }

                precioOriginal = parseFloat($promotionBaseAmount.val() || $precioInput.val() || 0) || 0;
                setPrecio(0, true);
                $loyaltyHint.text('La visita gratis se aplicara al guardar este servicio.');
                return;
            }

            $loyaltyHint.text(loyaltyState.summary);

            if (!$chkCumple.is(':checked') && !couponState) {
                setPrecio(precioOriginal, false);
            }
        });

        $('#cliente, #dni').on('input', function() {
            if (couponState) {
                clearPromotionUi(false, 'Se retiro el cupon porque cambiaste los datos del cliente.');
            }

            if ($useLoyaltyReward.is(':checked')) {
                clearLoyaltyRewardUi('Se retiro la visita gratis porque cambiaste el cliente.');
            }
        });

        $('#client-search-results').on('click', '.client-result', function() {
            if (couponState) {
                clearPromotionUi(false, 'Se retiro el cupon porque cambiaste el cliente del servicio.');
            }

            if ($useLoyaltyReward.is(':checked')) {
                clearLoyaltyRewardUi('Vuelve a marcar la visita gratis si deseas usarla con este cliente.');
            }
        });

        $('#sala_id').on('change', function() {
            precioOriginal = couponState
                ? (parseFloat($promotionBaseAmount.val() || precioOriginal || 0) || 0)
                : (parseFloat($('#precio').val() || 0) || 0);
            $promotionBaseAmount.val(precioOriginal.toFixed(2));

            if (couponState) {
                clearPromotionUi(false, 'Se retiro el cupon porque cambiaste la configuracion del servicio.');
            }

            if ($useLoyaltyReward.is(':checked')) {
                clearLoyaltyRewardUi('Se retiro la visita gratis porque cambiaste la configuracion del servicio.');
            }
        });

        $('#precio_display').on('blur', function() {
            if ($(this).prop('readonly')) {
                return;
            }

            precioOriginal = parseFloat($('#precio').val() || 0) || 0;
            $promotionBaseAmount.val(precioOriginal.toFixed(2));

            if (couponState) {
                clearPromotionUi(false, 'Se retiro el cupon porque cambiaste el precio base.');
            }
        });

        $('#is_cumple').on('change', function() {
            if (this.checked && (couponState || $promotionCode.val().trim() !== '')) {
                precioOriginal = parseFloat($promotionBaseAmount.val() || precioOriginal || 0) || 0;
                clearPromotionUi(true, 'Se retiro el cupon por la cortesia de cumpleanos.');
            }

            if (this.checked && $useLoyaltyReward.is(':checked')) {
                clearLoyaltyRewardUi('Se retiro la visita gratis por la cortesia de cumpleanos.');
            }
        });

        $('#alquiler-form').submit(function(e) {
            e.preventDefault();

            const formElement = this;
            
            var horaEntrada = $('#hora_entrada').val();
            var horaSalida = $('#hora_salida').val();
            var pelicula = $('#pelicula_id').val();
            var sala = $('#sala_id').val();
            var cliente = $('#cliente').val();
            var precio = parseFloat($('#precio').val()) || 0;

            // Validaciones con nuevos colores
            if (!pelicula) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Película no seleccionada',
                    text: 'Por favor seleccione una película',
                    confirmButtonText: 'Entendido',
                    confirmButtonColor: '#ff9f10' // Color naranja para advertencias
                });
                return;
            }
            
            if (!sala) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Sala no seleccionada',
                    text: 'Por favor seleccione una sala',
                    confirmButtonText: 'Entendido',
                    confirmButtonColor: '#ff9f10'
                });
                return;
            }
            
            if (!cliente) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Cliente requerido',
                    text: 'Por favor ingrese el nombre del cliente',
                    confirmButtonText: 'Entendido',
                    confirmButtonColor: '#ff9f10'
                });
                return;
            }

            if (!horaEntrada || !horaSalida) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Horario incompleto',
                    text: 'Selecciona la hora de entrada y verifica que la hora de salida se haya calculado.',
                    confirmButtonText: 'Entendido',
                    confirmButtonColor: '#ff9f10'
                });
                return;
            }

            // Una salida "menor" a la entrada es válida: la función termina después de medianoche
            if (horaSalida === horaEntrada) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error en horario',
                    text: 'La hora de salida no puede ser igual a la hora de entrada.',
                    confirmButtonText: 'Entendido',
                    confirmButtonColor: '#ff3b5c' // Color rojo para errores
                });
                return; // Importante detener la ejecución aquí
            }

            // si es cumpleaños y precio está en 0, mostramos en la confirmación que es gratuito
            const esCumple = $chkCumple.is(':checked');
            const usaFidelizacion = $useLoyaltyReward.is(':checked');
            const cruzaMedianoche = horaSalida < horaEntrada;
            const promoHtml = couponState ? `
                <div class="d-flex justify-content-between border-bottom py-2 text-success">
                    <span>Cupon:</span>
                    <strong>${escapeHtml(couponState.code)}</strong>
                </div>
                <div class="d-flex justify-content-between border-bottom py-2">
                    <span>Precio original:</span>
                    <strong>S/ ${parseFloat(couponState.original_amount).toFixed(2)}</strong>
                </div>
                <div class="d-flex justify-content-between border-bottom py-2 text-success">
                    <span>Descuento:</span>
                    <strong>- S/ ${parseFloat(couponState.discount_amount).toFixed(2)}</strong>
                </div>
            ` : '';
            const precioTexto = esCumple ? 'GRATIS (Cumpleaños)' : (usaFidelizacion ? 'GRATIS (Fidelización)' : 'S/ ' + precio.toFixed(2));

            Swal.fire({
                title: 'Confirmar alquiler',
                html: `
                    <div class="text-left">
                        <div class="mb-3 text-center">
                            <i class="fas fa-ticket-alt fa-2x" style="color: #00d474;"></i>
                        </div>
                        <div class="d-flex justify-content-between border-bottom py-2">
                            <span>Película:</span>
                            <strong>${escapeHtml($('#pelicula_search').val())}</strong>
                        </div>
                        <div class="d-flex justify-content-between border-bottom py-2">
                            <span>Sala:</span>
                            <strong>${escapeHtml($('#sala_id option:selected').text().trim())}</strong>
                        </div>
                        <div class="d-flex justify-content-between border-bottom py-2">
                            <span>Cliente:</span>
                            <strong>${escapeHtml(cliente)}</strong>
                        </div>
                        <div class="d-flex justify-content-between border-bottom py-2">
                            <span>Horario:</span>
                            <strong>${formatTimeLabel(horaEntrada)} – ${formatTimeLabel(horaSalida)}${cruzaMedianoche ? ' <small class="text-muted">(día siguiente)</small>' : ''}</strong>
                        </div>
                        ${promoHtml}
                        <div class="d-flex justify-content-between py-2">
                            <span>Precio:</span>
                            <strong>${precioTexto}</strong>
                        </div>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonColor: '#00d474', // Verde para confirmar
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Confirmar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Evitar doble registro por doble clic mientras se envía
                    $('#btn-submit').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i> Guardando…');
                    // enviar el formulario (si es cumpleaños el checkbox is_cumple ya está marcado y se enviará)
                    HTMLFormElement.prototype.submit.call(formElement);
                }
            });
        });

        // Validación de DNI (solo números)
        $('#dni').on('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    });
</script>
<script>
    $(function () {
        const $form = $('#alquiler-form');
        const $sourceRow = $form.children('.row').first();
        const $stages = $('#rental-wizard-stages');
        const $wizardActions = $('.rental-wizard-actions');
        const $dniSection = $('#dni-search-section');
        const $dniCard = $('#dni-search-card').detach();

        if (!$form.length || !$sourceRow.length || !$stages.length) {
            return;
        }

        $wizardActions.detach();

        const $movieField = $('#pelicula_search').closest('.form-group').detach();
        const $roomField = $('#sala_id').length
            ? $('#sala_id').closest('.form-group').detach()
            : $sourceRow.find('.border-left-warning').first().detach();
        const $loyaltyBox = $('#loyalty-box').detach();
        const $clientField = $('#cliente').closest('.form-group').detach();
        const $birthdayField = $('#is_cumple').closest('.form-group').detach();
        const $scheduleField = $('#hora_entrada').closest('.row').detach();
        const $priceField = $('#precio_display').closest('.form-group').detach();
        const $promotionField = $('#promotion_code').closest('.promo-box').detach();

        function createStage(number, icon, title, description) {
            return $('<section>', {
                class: 'rental-step' + (number === 1 ? ' is-active' : ''),
                'data-wizard-step': number,
                'aria-hidden': number === 1 ? 'false' : 'true'
            }).append(
                $('<div>', { class: 'rental-step__intro' }).append(
                    $('<i>', { class: 'fas ' + icon, 'aria-hidden': 'true' }),
                    $('<div>').append(
                        $('<h4>').text(title),
                        $('<p>').text(description)
                    )
                )
            );
        }

        const $step1 = createStage(1, 'fa-user-check', 'Identifica al cliente', 'Confirma el cliente que usará el servicio y revisa su fidelización.');
        const $step2 = createStage(2, 'fa-film', 'Prepara la experiencia', 'Selecciona la película y la sala disponible.');
        const $step3 = createStage(3, 'fa-clock', 'Define el horario y precio', 'Configura la duración, el precio y cualquier promoción aplicable.');
        const $step4 = createStage(4, 'fa-clipboard-check', 'Revisa antes de guardar', 'Verifica los datos principales del alquiler y confirma la operación.');

        $step1.append($('<div>', { class: 'rental-step__dni' }).append($dniCard));
        $step1.append($('<div>', { class: 'rental-step__grid' }).append($('<div>', { class: 'rental-step__field' }).append($clientField)));
        $('.rental-summary__loyalty-slot').append($loyaltyBox);
        $step2.append($('<div>', { class: 'rental-step__grid' }).append(
            $('<div>', { class: 'rental-step__field' }).append($movieField),
            $('<div>', { class: 'rental-step__field' }).append($roomField)
        ));
        $step3.append($('<div>', { class: 'rental-step__grid' }).append(
            $('<div>', { class: 'rental-step__field' }).append($birthdayField, $scheduleField, $priceField),
            $('<div>', { class: 'rental-step__field' }).append($promotionField)
        ));
        $step4.append($('<div>', { class: 'rental-review' }).append(
            $('<div>', { class: 'rental-review__item' }).append($('<span>', { class: 'rental-review__label' }).text('Cliente'), $('<strong>', { class: 'rental-review__value', 'data-review': 'client' }).text('Pendiente')),
            $('<div>', { class: 'rental-review__item' }).append($('<span>', { class: 'rental-review__label' }).text('Película'), $('<strong>', { class: 'rental-review__value', 'data-review': 'movie' }).text('Pendiente')),
            $('<div>', { class: 'rental-review__item' }).append($('<span>', { class: 'rental-review__label' }).text('Sala'), $('<strong>', { class: 'rental-review__value', 'data-review': 'room' }).text('Pendiente')),
            $('<div>', { class: 'rental-review__item' }).append($('<span>', { class: 'rental-review__label' }).text('Horario'), $('<strong>', { class: 'rental-review__value', 'data-review': 'schedule' }).text('Pendiente')),
            $('<div>', { class: 'rental-review__item' }).append($('<span>', { class: 'rental-review__label' }).text('Promoción'), $('<strong>', { class: 'rental-review__value', 'data-review': 'promotion' }).text('Sin cupón')),
            $('<div>', { class: 'rental-review__item' }).append($('<span>', { class: 'rental-review__label' }).text('Total'), $('<strong>', { class: 'rental-review__value is-total', 'data-review': 'total' }).text('S/ 0.00'))
        ));

        $stages.append($step1, $step2, $step3, $step4);
        $stages.after($wizardActions);
        $dniSection.remove();
        $sourceRow.remove();

        let currentStep = 1;
        const totalSteps = 4;
        const $cancel = $('#wizard-cancel');
        const $previous = $('#wizard-prev');
        const $next = $('#wizard-next');
        const $submit = $('#btn-submit');
        const $progressItems = $('[data-wizard-target]');

        function setSummaryCheck(name, complete) {
            const $check = $('[data-summary-check="' + name + '"]');
            $check.toggleClass('is-ok', complete);
            $check.find('i').attr('class', complete ? 'fas fa-check-circle' : 'far fa-circle');
        }

        function updateReview() {
            const room = $('#sala_id option:selected').text().trim() || 'Sin sala seleccionada';
            const entry = to12h($('#hora_entrada').val());
            const exit = to12h($('#hora_salida').val());
            const isBirthday = $('#is_cumple').is(':checked');
            const hasReward = $('#use_loyalty_reward').is(':checked');
            const price = isBirthday || hasReward ? (isBirthday ? 'Gratis · cumpleaños' : 'Gratis · fidelización') : 'S/ ' + (parseFloat($('#precio').val() || 0) || 0).toFixed(2);
            const promotion = $('#promotion_code').val().trim() || 'Sin cupón';
            const client = $('#cliente').val().trim() || 'Pendiente';
            const movie = $('#pelicula_search').val().trim() || 'Por configurar';
            const schedule = entry === '--:--' && exit === '--:--' ? 'Pendiente' : entry + ' – ' + exit;
            const hasClient = Boolean($('#cliente').val().trim());
            const hasMovie = Boolean($('#pelicula_id').val());
            const hasSchedule = Boolean($('#hora_entrada').val() && $('#hora_salida').val());

            $('[data-review="client"]').text(client);
            $('[data-review="movie"]').text(movie === 'Por configurar' ? 'Pendiente' : movie);
            $('[data-review="room"]').text(room);
            $('[data-review="schedule"]').text(schedule);
            $('[data-review="promotion"]').text(promotion);
            $('[data-review="total"]').text(price);

            $('[data-summary="client"]').text(client);
            $('[data-summary="movie"]').text(movie);
            $('[data-summary="room"]').text(room);
            $('[data-summary="schedule"]').text(schedule);
            $('[data-summary="promotion"]').text(promotion);
            $('[data-summary="total"]').text(price);
            setSummaryCheck('client', hasClient);
            setSummaryCheck('movie', hasMovie);
            setSummaryCheck('schedule', hasSchedule);
        }

        function isFreeService() {
            return $('#is_cumple').is(':checked')
                || $('#use_loyalty_reward').is(':checked')
                || !$('#promotion-summary').hasClass('d-none'); // cupón aplicado (puede dejarlo en 0)
        }

        function to12h(value) {
            if (!/^\d{2}:\d{2}$/.test(value || '')) return '--:--';
            const [h, m] = value.split(':').map(Number);
            return String(h % 12 || 12).padStart(2, '0') + ':' + String(m).padStart(2, '0') + (h >= 12 ? ' p. m.' : ' a. m.');
        }

        function validateStep(step) {
            let message = '';
            if (step === 1 && !$('#cliente').val().trim()) {
                message = 'Ingresa o selecciona el nombre del cliente para continuar.';
                $('#cliente').trigger('focus');
            } else if (step === 2 && !$('#pelicula_id').val()) {
                message = 'Selecciona una película para continuar.';
                $('#pelicula_search').trigger('focus');
            } else if (step === 2 && !$('#sala_id').val()) {
                message = 'Selecciona una sala disponible para continuar.';
                $('#sala_id').trigger('focus');
            } else if (step === 3 && !$('#hora_entrada').val()) {
                message = 'Define la hora de entrada para continuar.';
                $('.hp-time-picker[data-target="hora_entrada"] .hp-time-trigger').trigger('focus');
            } else if (step === 3 && !$('#hora_salida').val()) {
                message = 'No se pudo calcular la hora de salida: vuelve al paso 2 y elige la película de la lista.';
            } else if (step === 3 && !isFreeService() && !(parseFloat($('#precio').val()) > 0)) {
                message = 'Ingresa el precio del servicio. Solo puede quedar en S/ 0.00 con cortesía de cumpleaños o visita gratis.';
                $('#precio_display').trigger('focus');
            }

            if (message) {
                if (window.Swal) {
                    const primary = getComputedStyle(document.documentElement).getPropertyValue('--hp-primary').trim() || '#17a9d4';
                    Swal.fire({ icon: 'info', title: 'Completa este paso', text: message, confirmButtonColor: primary });
                }
                return false;
            }
            return true;
        }

        // La entrada se llena sola con la hora actual, salvo que el usuario haya elegido otra.
        let entradaManual = Boolean($('#hora_entrada').val());
        $('.hp-time-picker[data-target="hora_entrada"] .hp-time-apply').on('click', function () { entradaManual = true; });
        $('#hora-entrada-ahora').on('click', function (event) { if (event.originalEvent) entradaManual = false; });

        function setStep(step) {
            currentStep = Math.max(1, Math.min(totalSteps, step));
            if (currentStep === 3 && !entradaManual) $('#hora-entrada-ahora').trigger('click');
            $('.rental-step').each(function () {
                const active = Number($(this).data('wizard-step')) === currentStep;
                $(this).toggleClass('is-active', active).attr('aria-hidden', active ? 'false' : 'true');
            });
            $progressItems.each(function () {
                const target = Number($(this).data('wizard-target'));
                $(this).toggleClass('is-active', target === currentStep).toggleClass('is-complete', target < currentStep).attr('aria-selected', target === currentStep ? 'true' : 'false');
            });
            // El primer paso es de entrada: solo debe ofrecer Continuar.
            // Desde el segundo paso se habilita Atrás y también la salida.
            const isFirstStep = currentStep === 1;
            $cancel.prop('hidden', isFirstStep).attr('aria-hidden', isFirstStep ? 'true' : 'false');
            $previous.prop('hidden', isFirstStep).attr('aria-hidden', isFirstStep ? 'true' : 'false');
            $next.prop('hidden', currentStep === totalSteps);
            $submit.prop('hidden', currentStep !== totalSteps);
            if (currentStep === totalSteps) {
                updateReview();
            }
        }

        $next.on('click', function () {
            if (validateStep(currentStep)) setStep(currentStep + 1);
        });
        $previous.on('click', function () { setStep(currentStep - 1); });
        $progressItems.on('click', function () {
            const target = Number($(this).data('wizard-target'));
            if (target <= currentStep) setStep(target);
            else if (target === currentStep + 1 && validateStep(currentStep)) setStep(target);
        });
        $('#cliente, #pelicula_search, #sala_id, #hora_entrada, #hora_salida, #precio_display, #promotion_code, #is_cumple, #use_loyalty_reward').on('input change', updateReview);

        $('#dni-search-submit').on('click', function () {
            const dni = ($('#dni').val() || '').replace(/\D/g, '');
            $('#dni').val(dni);

            if (dni.length !== 8) {
                const primary = getComputedStyle(document.documentElement).getPropertyValue('--hp-primary').trim() || '#17a9d4';
                if (window.Swal) Swal.fire({ icon: 'info', title: 'DNI incompleto', text: 'Ingresa un DNI válido de 8 dígitos.', confirmButtonColor: primary });
                $('#dni').trigger('focus');
                return;
            }

            const temporaryForm = $('<form>', {
                method: 'POST',
                action: $('#dni-search-form').data('dni-search-action'),
                style: 'display:none'
            });
            temporaryForm.append($('<input>', { type: 'hidden', name: '_token', value: $('meta[name="csrf-token"]').attr('content') }));
            temporaryForm.append($('<input>', { type: 'hidden', name: 'dni', value: dni }));
            $('body').append(temporaryForm);
            temporaryForm[0].submit();
        });
        $('#dni').on('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); $('#dni-search-submit').trigger('click'); } });

        // Si el servidor devolvió errores, abrir directamente el paso donde está el problema
        const serverErrorKeys = @json($errors->keys());
        const stepForField = { cliente: 1, cliente_id: 1, cliente_dni: 1, pelicula_id: 2, sala_id: 2 };
        const errorSteps = serverErrorKeys.map((key) => stepForField[key] || 3);
        updateReview();
        setStep(errorSteps.length ? Math.min(...errorSteps) : 1);
    });
</script>
@endsection
