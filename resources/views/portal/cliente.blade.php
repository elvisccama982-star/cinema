@php
    $nombreEmpresa = $company->display_name ?? config('app.name', 'Cine');
    $iniciales = collect(explode(' ', trim($nombreEmpresa)))->filter()->take(2)->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1)))->implode('') ?: 'C';

    $visitasPagadas = (int) $loyaltyStatus['paid_visits'];
    $visitasGratis = (int) $loyaltyStatus['free_visits_used'];
    $requeridas = (int) $loyaltyStatus['required_visits'];
    $avance = (int) $loyaltyStatus['cycle_progress'];
    $faltan = (int) $loyaltyStatus['visits_to_next_reward'];
    $cortesias = (int) $loyaltyStatus['available_rewards'];
    $porcentaje = $requeridas > 0 ? min(100, (int) round($avance / $requeridas * 100)) : 0;
    $generales = $promociones->where('is_personal', false)->values();
    $personales = $promociones->where('is_personal', true)->values();
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#f8fafc">
    <title>Portal de cliente | {{ $nombreEmpresa }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --fondo: #f8fafc;
            --superficie: #ffffff;
            --tinta: #0f172a;
            --suave: #64748b;
            --borde: #e2e8f0;
            --primario: #4f46e5;
            --primario-oscuro: #4338ca;
            --primario-suave: #eef2ff;
            --primario-borde: #c7d2fe;
            --error: #991b1b;
            --error-suave: #fee2e2;
            --radio-md: 12px;
            --radio-lg: 20px;
            --sombra: 0 1px 2px 0 rgb(0 0 0 / .05);
            --sombra-md: 0 4px 6px -1px rgb(0 0 0 / .1), 0 2px 4px -2px rgb(0 0 0 / .1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background: var(--fondo);
            color: var(--tinta);
            font-family: 'Inter', -apple-system, 'Segoe UI', sans-serif;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        .portal { display: flex; flex-direction: column; gap: 1.5rem; width: min(1200px, 92%); margin: 2rem auto 3rem; }

        .marca { display: flex; align-items: center; gap: 1rem; }
        .marca__logo { display: grid; flex: none; place-items: center; width: 52px; height: 52px; overflow: hidden; border: 1px solid var(--borde); border-radius: var(--radio-md); background: var(--superficie); color: var(--primario); font-weight: 800; }
        .marca__logo img { width: 100%; height: 100%; object-fit: contain; }
        .marca strong { display: block; font-size: 1.15rem; font-weight: 800; }
        .marca span { color: var(--suave); font-size: .9rem; }

        .busqueda { padding: 2rem; border: 1px solid var(--borde); border-radius: var(--radio-lg); background: var(--superficie); box-shadow: var(--sombra-md); text-align: center; }
        .busqueda h1 { margin-bottom: .5rem; font-size: 1.5rem; font-weight: 800; }
        .busqueda > p { margin-bottom: 1.5rem; color: var(--suave); }
        .busqueda form { display: flex; gap: .75rem; max-width: 600px; margin: 0 auto; }
        .busqueda input { flex: 1; min-width: 0; padding: 1rem 1.5rem; border: 1px solid var(--borde); border-radius: var(--radio-md); outline: 0; background: var(--fondo); color: var(--tinta); font: inherit; font-size: 1rem; font-weight: 600; }
        .busqueda input:focus { border-color: var(--primario); background: var(--superficie); box-shadow: 0 0 0 3px rgba(79, 70, 229, .15); }
        .busqueda button { flex: none; padding: 0 2rem; border: 0; border-radius: var(--radio-md); background: var(--primario); color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
        .busqueda button:hover { background: var(--primario-oscuro); }
        .aviso { max-width: 600px; margin: 1rem auto 0; padding: .85rem 1.1rem; border-radius: var(--radio-md); background: var(--error-suave); color: var(--error); font-size: .92rem; font-weight: 500; }

        .rejilla { display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; align-items: start; }
        .columna { display: flex; flex-direction: column; gap: 1.5rem; min-width: 0; }

        .tarjeta { overflow: hidden; border: 1px solid var(--borde); border-radius: var(--radio-lg); background: var(--superficie); box-shadow: var(--sombra); }
        .tarjeta__cabeza { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--borde); }
        .tarjeta__cabeza h2 { font-size: 1.15rem; font-weight: 700; }
        .tarjeta__cabeza p { margin-top: .15rem; color: var(--suave); font-size: .85rem; }
        .tarjeta__cuerpo { padding: 1.5rem; }

        .insignia { flex: none; padding: .3rem .75rem; border: 1px solid var(--borde); border-radius: 99px; background: #f1f5f9; color: var(--suave); font-size: .75rem; font-weight: 700; }
        .insignia--azul { border-color: #e0e7ff; background: var(--primario-suave); color: var(--primario); }

        .cifras { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
        .cifra { padding: 1.25rem; border: 1px solid var(--borde); border-radius: var(--radio-md); background: var(--fondo); }
        .cifra--destacada { border-color: var(--primario-borde); background: var(--primario-suave); }
        .cifra__etiqueta { margin-bottom: .5rem; color: var(--suave); font-size: .75rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .cifra__valor { font-size: 2rem; font-weight: 800; line-height: 1; }
        .cifra--destacada .cifra__valor { color: var(--primario); }
        .cifra__nota { margin-top: .5rem; color: var(--suave); font-size: .8rem; }

        .avance { margin-top: 1.5rem; padding: 1.25rem; border: 1px solid var(--borde); border-radius: var(--radio-md); }
        .avance__fila { display: flex; justify-content: space-between; gap: 1rem; margin-bottom: .75rem; font-size: .9rem; font-weight: 600; }
        .avance__pista { height: 10px; overflow: hidden; border-radius: 99px; background: var(--borde); }
        .avance__barra { height: 100%; border-radius: 99px; background: var(--primario); }
        .avance__nota { margin-top: .75rem; color: var(--suave); font-size: .9rem; }
        .avance__nota strong { color: var(--primario); }

        .promos__titulo { display: flex; align-items: center; justify-content: space-between; margin-bottom: .85rem; font-size: 1rem; font-weight: 700; }
        .promos__grupo + .promos__grupo { margin-top: 1.5rem; }
        .promos__lista { display: grid; gap: 1rem; }
        .promo { padding: 1.25rem; border: 1px solid var(--borde); border-radius: var(--radio-md); }
        .promo--personal { border-left: 4px solid var(--primario); background: var(--fondo); }
        .promo__cabeza { display: flex; align-items: center; justify-content: space-between; gap: .75rem; }
        .promo__codigo { overflow: hidden; padding: .25rem .5rem; border-radius: 6px; background: var(--borde); font-family: Consolas, Menlo, monospace; font-size: .85rem; font-weight: 700; text-overflow: ellipsis; }
        .promo__copiar { flex: none; min-height: 32px; padding: 0 .75rem; border: 1px solid var(--borde); border-radius: 8px; background: var(--superficie); color: var(--tinta); font: inherit; font-size: .78rem; font-weight: 600; cursor: pointer; }
        .promo__copiar:hover { border-color: var(--primario); color: var(--primario); }
        .promo__nombre { margin-top: .75rem; font-size: 1.05rem; font-weight: 700; }
        .promo__texto { margin-top: .15rem; color: var(--suave); font-size: .9rem; }
        .promo__pie { display: flex; justify-content: space-between; gap: 1rem; margin-top: .85rem; padding-top: .85rem; border-top: 1px solid var(--borde); color: var(--suave); font-size: .8rem; font-weight: 600; }
        .promo__pie strong { color: var(--primario); }

        .perfil { margin-bottom: .75rem; padding: 1.25rem; border: 1px solid var(--borde); border-radius: var(--radio-md); background: var(--fondo); text-align: center; }
        .perfil__avatar { display: grid; place-items: center; width: 64px; height: 64px; margin: 0 auto .75rem; border-radius: 50%; background: var(--primario-suave); color: var(--primario); font-size: 1.5rem; font-weight: 700; }
        .perfil__nombre { font-size: 1.1rem; font-weight: 800; }
        .dato { display: flex; justify-content: space-between; gap: 1rem; padding: .85rem 0; border-bottom: 1px solid var(--borde); font-size: .9rem; }
        .dato:last-child { padding-bottom: 0; border-bottom: 0; }
        .dato span { color: var(--suave); font-weight: 500; }

        .pasos { padding-left: 1.25rem; color: var(--suave); font-size: .9rem; }
        .pasos li + li { margin-top: .5rem; }

        .vacio { max-width: 600px; margin: 0 auto; padding: 1rem; color: var(--suave); text-align: center; }

        footer { padding-top: .5rem; color: var(--suave); font-size: .82rem; text-align: center; }

        @media (max-width: 992px) {
            .rejilla { grid-template-columns: 1fr; }
        }

        @media (max-width: 640px) {
            .portal { width: auto; margin: 1rem 16px 2rem; gap: 1rem; }
            .columna { gap: 1rem; }
            .busqueda { padding: 1.25rem; }
            .busqueda input { padding: .9rem 1rem; }
            .busqueda button { padding: 0 1.25rem; }
            .tarjeta__cabeza { padding: 1rem 1.25rem; }
            .tarjeta__cuerpo { padding: 1.25rem; }
            .cifras { gap: .5rem; }
            .cifra { padding: .85rem .6rem; text-align: center; }
            .cifra__etiqueta { font-size: .64rem; letter-spacing: 0; }
            .cifra__valor { font-size: 1.5rem; }
            .cifra__nota { display: none; }
        }

        @media (pointer: coarse) {
            .promo__copiar { min-height: 42px; }
        }
    </style>
</head>
<body>
<main class="portal">
    <header class="marca">
        <span class="marca__logo">
            @if ($company->logo_url)
                <img src="{{ $company->logo_url }}" alt="">
            @else
                {{ $iniciales }}
            @endif
        </span>
        <div>
            <strong>{{ $nombreEmpresa }}</strong>
            <span>Portal de cliente</span>
        </div>
    </header>

    <section class="busqueda">
        <h1>Consulta tu estado</h1>
        <p>Ingresa tu número de DNI para ver tus visitas, premios y beneficios.</p>
        <form action="{{ route('portal.cliente.consultar') }}" method="POST" autocomplete="off">
            @csrf
            <input type="text" name="dni" value="{{ $dni }}" inputmode="numeric" maxlength="8" pattern="\d{8}" placeholder="Ej: 12345678" aria-label="DNI de 8 dígitos" title="DNI de 8 dígitos" autocomplete="off" required>
            <button type="submit">Consultar</button>
        </form>
        @if ($searchError)
            <div class="aviso" role="alert">{{ $searchError }}</div>
        @endif
    </section>

    @if ($cliente)
        <section class="rejilla">
            <div class="columna">
                <article class="tarjeta">
                    <div class="tarjeta__cabeza">
                        <div>
                            <h2>Hola, {{ $nombreCorto }}</h2>
                            <p>Tu resumen de visitas y cortesías.</p>
                        </div>
                    </div>
                    <div class="tarjeta__cuerpo">
                        <div class="cifras">
                            <div class="cifra">
                                <div class="cifra__etiqueta">Acumuladas</div>
                                <div class="cifra__valor">{{ $visitasPagadas + $visitasGratis }}</div>
                                <div class="cifra__nota">Todas tus visitas</div>
                            </div>
                            <div class="cifra cifra--destacada">
                                <div class="cifra__etiqueta">Para tu premio</div>
                                <div class="cifra__valor">{{ $avance }}</div>
                                <div class="cifra__nota">De {{ $requeridas }} visitas</div>
                            </div>
                            <div class="cifra cifra--destacada">
                                <div class="cifra__etiqueta">Cortesías</div>
                                <div class="cifra__valor">{{ $cortesias }}</div>
                                <div class="cifra__nota">{{ $cortesias > 0 ? '¡Listas para usar!' : 'Sigue acumulando' }}</div>
                            </div>
                        </div>

                        <div class="avance">
                            <div class="avance__fila">
                                <span>Avance hacia tu visita gratis</span>
                                <span>{{ $avance }} / {{ $requeridas }}</span>
                            </div>
                            <div class="avance__pista" role="img" aria-label="{{ $avance }} de {{ $requeridas }} visitas para tu visita gratis">
                                <div class="avance__barra" style="width: {{ $porcentaje }}%;"></div>
                            </div>
                            <div class="avance__nota">
                                @if ($cortesias > 0)
                                    <strong>{{ $cortesias === 1 ? '¡Tienes 1 visita gratis!' : '¡Tienes ' . $cortesias . ' visitas gratis!' }}</strong> Pídela en recepción.
                                @else
                                    {{ $faltan === 1 ? 'Te falta 1 visita para tu visita gratis' : 'Te faltan ' . $faltan . ' visitas para tu visita gratis' }}
                                @endif
                            </div>
                        </div>
                    </div>
                </article>

                @if ($promociones->isNotEmpty())
                    <article class="tarjeta">
                        <div class="tarjeta__cabeza">
                            <div>
                                <h2>Mis promociones</h2>
                                <p>Beneficios activos para usar en tu visita.</p>
                            </div>
                            <span class="insignia">{{ $promociones->count() === 1 ? '1 activa' : $promociones->count() . ' activas' }}</span>
                        </div>
                        <div class="tarjeta__cuerpo">
                            @foreach ([['Para ti', 'Exclusivas', $personales, true], ['Promociones generales', 'Para todos', $generales, false]] as [$titulo, $etiqueta, $lista, $esPersonal])
                                @if ($lista->isNotEmpty())
                                    <div class="promos__grupo">
                                        <div class="promos__titulo">
                                            <span>{{ $titulo }}</span>
                                            <span class="insignia {{ $esPersonal ? 'insignia--azul' : '' }}">{{ $etiqueta }}</span>
                                        </div>
                                        <div class="promos__lista">
                                            @foreach ($lista as $promo)
                                                <div class="promo {{ $esPersonal ? 'promo--personal' : '' }}">
                                                    <div class="promo__cabeza">
@if ($esPersonal)
<span class="promo__codigo">Pídela en caja con tu DNI</span>
@else
                                                        <code class="promo__codigo">{{ $promo['code'] }}</code>
                                                        <button type="button" class="promo__copiar" data-codigo="{{ $promo['code'] }}">Copiar</button>
                                                    @endif
</div>
                                                    <div class="promo__nombre">{{ $promo['name'] }}</div>
                                                    @if ($promo['description'])
                                                        <div class="promo__texto">{{ $promo['description'] }}</div>
                                                    @endif
                                                    <div class="promo__pie">
                                                        <strong>{{ $promo['discount_label'] }}</strong>
                                                        <span>{{ $promo['ends_at'] ? 'Vence el ' . $promo['ends_at'] : 'Sin vencimiento' }}</span>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </article>
                @endif
            </div>

            <aside class="columna">
                <article class="tarjeta">
                    <div class="tarjeta__cabeza"><h2>Perfil de cliente</h2></div>
                    <div class="tarjeta__cuerpo">
                        <div class="perfil">
                            <div class="perfil__avatar" aria-hidden="true">{{ mb_substr($nombreCorto, 0, 1) }}</div>
                            <div class="perfil__nombre">{{ $nombreCorto }}</div>
                        </div>
                        <div class="dato"><span>Promociones activas</span><strong>{{ $promociones->count() }}</strong></div>
                        <div class="dato"><span>Cortesías usadas</span><strong>{{ $visitasGratis }}</strong></div>
                        <div class="dato"><span>Siguiente cortesía</span><strong>{{ $cortesias > 0 ? '¡Disponible!' : 'Faltan ' . $faltan }}</strong></div>
                    </div>
                </article>

                <article class="tarjeta">
                    <div class="tarjeta__cabeza"><h2>¿Cómo funciona?</h2></div>
                    <div class="tarjeta__cuerpo">
                        <ul class="pasos">
                            <li>Da tu DNI en recepción cada vez que nos visites.</li>
                            <li>Tus visitas pagadas se suman automáticamente.</li>
                            <li>Con {{ $requeridas }} visitas, la siguiente es gratis.</li>
                        </ul>
                    </div>
                </article>
            </aside>
        </section>
    @elseif (! $searchError)
        <p class="vacio">Con {{ $requeridas }} visitas pagadas, tu siguiente visita es gratis.</p>
    @endif

    <footer>{{ collect([$nombreEmpresa, $company->phone, $company->address])->filter()->implode(' · ') }}</footer>
</main>

<script>
    document.querySelectorAll('[data-codigo]').forEach((boton) => {
        boton.addEventListener('click', async () => {
            const codigo = boton.dataset.codigo;
            try {
                await navigator.clipboard.writeText(codigo);
            } catch (error) {
                // Sin HTTPS el navegador no deja usar el portapapeles moderno
                const campo = document.createElement('textarea');
                campo.value = codigo;
                document.body.appendChild(campo);
                campo.select();
                document.execCommand('copy');
                campo.remove();
            }
            boton.textContent = '¡Copiado!';
            setTimeout(() => { boton.textContent = 'Copiar'; }, 1800);
        });
    });
</script>
</body>
</html>
