@extends('layouts.admin')

@section('title', 'Salas en vivo')

@push('css')
<style>
    .sv { padding: 18px 24px 30px; }
    .sv-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; margin-bottom: 16px; }
    .sv-head h1 { margin: 0; color: var(--hp-ink); font-size: 1.6rem; font-weight: 800; letter-spacing: -.02em; }
    .sv-head p { margin: 2px 0 0; color: var(--hp-muted); font-size: .86rem; }
    .sv-estado { display: inline-flex; align-items: center; gap: 7px; color: var(--hp-muted); font-size: .8rem; }
    .sv-estado::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: var(--hp-success); }
    .sv-estado.is-error { color: var(--hp-danger); font-weight: 700; }
    .sv-estado.is-error::before { background: var(--hp-danger); }

    .sv-resumen { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 10px; margin-bottom: 16px; }
    .sv-dato { padding: 12px 14px; border: 1px solid var(--hp-border); border-radius: 14px; background: var(--hp-surface); }
    .sv-dato span { display: block; color: var(--hp-muted); font-size: .76rem; }
    .sv-dato strong { color: var(--hp-ink); font-size: 1.4rem; font-weight: 800; font-variant-numeric: tabular-nums; }
    .sv-dato[data-resumen="excedida"].has-valor strong { color: var(--hp-danger); }
    .sv-dato[data-resumen="por_terminar"].has-valor strong { color: var(--hp-warning); }

    .sv-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); gap: 14px; }
    .sv-card {
        --sv-color: var(--hp-muted);
        display: flex; flex-direction: column; overflow: hidden;
        border: 1px solid var(--hp-border); border-radius: 16px; background: var(--hp-surface);
        box-shadow: var(--hp-shadow);
    }
    .sv-card[data-fase="libre"] { --sv-color: var(--hp-success); }
    .sv-card[data-fase="programada"] { --sv-color: var(--hp-info); }
    .sv-card[data-fase="en_sala"] { --sv-color: var(--hp-primary); }
    .sv-card[data-fase="por_terminar"] { --sv-color: var(--hp-warning); }
    .sv-card[data-fase="excedida"] { --sv-color: var(--hp-danger); border-color: var(--hp-danger); }
    .sv-card[data-fase="cumple"] { --sv-color: var(--ios-purple, #af52de); }
    .sv-card[data-fase="revisar"] { --sv-color: var(--hp-warning); }

    .sv-card__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; padding: 14px 16px 10px; }
    .sv-card__sala { min-width: 0; }
    .sv-card__sala h2 { margin: 0; color: var(--hp-ink); font-size: 1.1rem; font-weight: 800; letter-spacing: -.01em; }
    .sv-card__sala span { color: var(--hp-muted); font-size: .74rem; }
    .sv-pill { display: inline-flex; flex: none; align-items: center; gap: 5px; padding: 4px 9px; border-radius: 999px; background: color-mix(in srgb, var(--sv-color) 14%, transparent); color: var(--sv-color); font-size: .72rem; font-weight: 700; white-space: nowrap; }
    .sv-pill i { font-size: .66rem; }

    .sv-card__cuerpo { flex: 1; padding: 0 16px 12px; }
    .sv-card__cuerpo--vacio { color: var(--hp-muted); font-size: .84rem; }
    .sv-cliente { overflow: hidden; color: var(--hp-ink); font-size: .92rem; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
    .sv-pelicula { overflow: hidden; color: var(--hp-muted); font-size: .78rem; text-overflow: ellipsis; white-space: nowrap; }
    .sv-tiempo { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; margin-top: 10px; color: var(--hp-muted); font-size: .74rem; }
    .sv-tiempo__valor { color: var(--sv-color); font-size: 1.05rem; font-weight: 800; font-variant-numeric: tabular-nums; }
    .sv-barra { height: 6px; margin-top: 6px; overflow: hidden; border-radius: 999px; background: var(--hp-surface-2); }
    .sv-barra__avance { display: block; width: 0; height: 100%; border-radius: inherit; background: var(--sv-color); }
    .sv-cuenta { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; margin-top: 10px; color: var(--hp-muted); font-size: .74rem; }
    .sv-cuenta strong { color: var(--hp-ink); font-size: .95rem; font-weight: 800; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .sv-mas { margin-top: 6px; color: var(--hp-muted); font-size: .72rem; }

    .sv-card__acciones { display: flex; flex-wrap: wrap; gap: 6px; padding: 10px 16px 14px; border-top: 1px solid var(--hp-border); }
    .sv-card__acciones:empty { display: none; }
    .sv-btn { display: inline-flex; flex: 1; align-items: center; justify-content: center; gap: 6px; min-height: 36px; padding: 6px 10px; border: 1px solid var(--hp-border); border-radius: 10px; background: var(--hp-surface); color: var(--hp-ink); font-size: .78rem; font-weight: 700; white-space: nowrap; }
    .sv-btn:hover { border-color: var(--hp-primary); color: var(--hp-primary); text-decoration: none; }
    /* Los enlaces del panel traen su propio color: sin esto el texto se perdía sobre el fondo */
    body.hp-app-shell .hp-main .sv-btn--principal, body.hp-app-shell .hp-main .sv-btn--principal:hover { flex: 1 1 100%; border-color: var(--hp-primary); background: var(--hp-primary); color: #fff !important; }
    body.hp-app-shell .hp-main .sv-btn--principal:hover { filter: brightness(.95); }
    .sv-vacio { grid-column: 1 / -1; padding: 40px; color: var(--hp-muted); text-align: center; }

    @media (max-width: 575.98px) {
        .sv { padding: 12px 12px 24px; }
        .sv-resumen { grid-template-columns: repeat(2, 1fr); }
        .sv-grid { grid-template-columns: 1fr; }
    }

    @media (pointer: coarse) {
        .sv-btn { min-height: 44px; }
    }
</style>
@endpush

@section('content')
<div class="sv">
    <div class="sv-head">
        <div>
            <h1>Salas en vivo</h1>
            <p>Qué pasa en cada sala ahora mismo.</p>
        </div>
        <span class="sv-estado" id="sv-estado" role="status">Actualizado ahora</span>
    </div>

    <div class="sv-resumen">
        @foreach ([
            ['libre', 'Libres'],
            ['en_sala', 'En sala'],
            ['por_terminar', 'Por terminar'],
            ['excedida', 'Tiempo cumplido'],
        ] as [$clave, $etiqueta])
            <div class="sv-dato" data-resumen="{{ $clave }}">
                <span>{{ $etiqueta }}</span>
                <strong>{{ $resumen[$clave] ?? 0 }}</strong>
            </div>
        @endforeach
    </div>

    <div class="sv-grid" id="sv-grid" data-url="{{ route('salas.en-vivo.tarjetas') }}">
        @include('salas.partials.en-vivo-tarjetas')
    </div>
</div>
@endsection

@section('js')
<script>
(function () {
    const AVISO = {{ \App\Support\SalasEnVivo::AVISO_SEGUNDOS }};
    const ACTUALIZAR_CADA = 30000;
    const TEXTOS = @json(collect($fases)->map(fn ($fase) => $fase['texto']));
    const ICONOS = @json(collect($fases)->map(fn ($fase) => $fase['icono']));
    const grid = document.getElementById('sv-grid');
    const estado = document.getElementById('sv-estado');
    const tituloBase = document.title;
    let diferencia = 0;
    let ultimaCarga = Date.now();
    let fallo = false;

    function sincronizarReloj() {
        const datos = grid.querySelector('.sv-datos');
        if (datos) diferencia = Number(datos.dataset.ahora) - Math.floor(Date.now() / 1000);
    }

    function duracion(segundos) {
        if (segundos < 60) return segundos + ' s';
        const minutos = Math.floor(segundos / 60);
        const horas = Math.floor(minutos / 60);
        return horas ? horas + ' h ' + (minutos % 60) + ' min' : minutos + ' min';
    }

    // El cambio de fase se ve al instante, sin esperar la siguiente actualización
    function pintarTarjeta(tarjeta, ahora) {
        if (!tarjeta.dataset.salida) return;

        const entrada = Number(tarjeta.dataset.entrada);
        const salida = Number(tarjeta.dataset.salida);
        let fase = 'en_sala';
        let texto = 'Quedan ' + duracion(salida - ahora);

        if (ahora < entrada) {
            fase = 'programada';
            texto = 'Empieza en ' + duracion(entrada - ahora);
        } else if (ahora >= salida) {
            fase = 'excedida';
            texto = 'Se pasó ' + duracion(ahora - salida);
        } else if (salida - ahora <= AVISO) {
            fase = 'por_terminar';
        }

        if (tarjeta.dataset.fase !== fase) {
            tarjeta.dataset.fase = fase;
            tarjeta.querySelector('.sv-pill__texto').textContent = TEXTOS[fase];
            tarjeta.querySelector('.sv-pill i').className = 'fas ' + ICONOS[fase];
        }

        tarjeta.querySelector('.sv-tiempo__valor').textContent = texto;
        const avance = fase === 'programada' ? 0 : Math.min(100, (ahora - entrada) / (salida - entrada) * 100);
        tarjeta.querySelector('.sv-barra__avance').style.width = avance + '%';
    }

    function pintar() {
        const ahora = Math.floor(Date.now() / 1000) + diferencia;
        const tarjetas = [...grid.querySelectorAll('.sv-card')];
        tarjetas.forEach((tarjeta) => pintarTarjeta(tarjeta, ahora));

        document.querySelectorAll('[data-resumen]').forEach((dato) => {
            const cantidad = tarjetas.filter((t) => t.dataset.fase === dato.dataset.resumen).length;
            dato.querySelector('strong').textContent = cantidad;
            dato.classList.toggle('has-valor', cantidad > 0);
        });

        const excedidas = tarjetas.filter((t) => t.dataset.fase === 'excedida').length;
        document.title = (excedidas ? '(' + excedidas + ') ' : '') + tituloBase;

        if (!fallo) {
            const segundos = Math.round((Date.now() - ultimaCarga) / 1000);
            estado.textContent = segundos < 5 ? 'Actualizado ahora' : 'Actualizado hace ' + duracion(segundos);
        }
    }

    async function actualizar() {
        try {
            const respuesta = await fetch(grid.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, redirect: 'manual' });

            // Sesión vencida o permiso retirado: la recarga lleva a la pantalla que corresponda
            if (respuesta.type === 'opaqueredirect' || respuesta.status === 401 || respuesta.status === 403) {
                location.reload();
                return;
            }
            if (!respuesta.ok) throw new Error(respuesta.status);

            grid.innerHTML = await respuesta.text();
            sincronizarReloj();
            ultimaCarga = Date.now();
            fallo = false;
            estado.classList.remove('is-error');
        } catch (error) {
            fallo = true;
            estado.classList.add('is-error');
            estado.textContent = 'Sin conexión: los datos pueden estar desactualizados';
        }
        pintar();
    }

    sincronizarReloj();
    pintar();
    setInterval(pintar, 1000);
    setInterval(() => { if (!document.hidden) actualizar(); }, ACTUALIZAR_CADA);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) actualizar(); });
})();
</script>
@endsection
