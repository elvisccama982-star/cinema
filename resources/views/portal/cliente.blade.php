@php
    $nombreEmpresa = $company->display_name ?? config('app.name', 'Cine');
    $iniciales = collect(explode(' ', trim($nombreEmpresa)))->filter()->take(2)->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1)))->implode('') ?: 'C';

    $visitasPagadas = (int) $loyaltyStatus['paid_visits'];
    $visitasGratis = (int) $loyaltyStatus['free_visits_used'];
    $requeridas = (int) $loyaltyStatus['required_visits'];
    $avance = (int) $loyaltyStatus['cycle_progress'];
    $faltan = (int) $loyaltyStatus['visits_to_next_reward'];
    $cortesias = (int) $loyaltyStatus['available_rewards'];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#f5f5fa">
    <title>Mis visitas | {{ $nombreEmpresa }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --marca: #5856d6;
            --marca-fin: #7a5af8;
            --fondo: #f5f5fa;
            --fondo-alto: #e9e9fb;
            --superficie: #ffffff;
            --superficie-2: #f3f3f8;
            --tinta: #1c1c1e;
            --suave: #6e6e73;
            --borde: #e5e5ea;
            --error: #c5281c;
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --marca: #8583ff;
                --marca-fin: #a18bff;
                --fondo: #000000;
                --fondo-alto: #1a1a33;
                --superficie: #1c1c1e;
                --superficie-2: #2c2c2e;
                --tinta: #ffffff;
                --suave: #a1a1a6;
                --borde: #38383a;
                --error: #ff6961;
            }
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            background: linear-gradient(180deg, var(--fondo-alto) 0, var(--fondo) 300px) no-repeat var(--fondo);
            color: var(--tinta);
            font-family: 'Inter', -apple-system, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.45;
            -webkit-font-smoothing: antialiased;
        }

        .portada { padding: 22px 16px 16px; color: var(--tinta); }
        .portada__marca { display: flex; align-items: center; gap: 12px; width: min(560px, 100%); margin: 0 auto; }
        .portada__logo { display: grid; flex: none; place-items: center; width: 46px; height: 46px; overflow: hidden; border-radius: 13px; background: var(--superficie); box-shadow: 0 2px 8px rgba(28, 28, 60, .1); color: var(--marca); font-weight: 800; }
        .portada__logo img { width: 100%; height: 100%; object-fit: contain; }
        .portada__marca strong { display: block; font-size: 1.05rem; font-weight: 700; }
        .portada__marca span { color: var(--suave); font-size: .84rem; }

        main { display: grid; gap: 14px; width: min(560px, 100%); margin: 0 auto; padding: 0 16px 32px; }

        .tarjeta { min-width: 0; padding: 18px; border-radius: 20px; background: var(--superficie); box-shadow: 0 8px 28px rgba(28, 28, 60, .07); }
        .tarjeta h1 { font-size: 1.3rem; font-weight: 800; letter-spacing: -.02em; }
        .tarjeta h2 { font-size: 1rem; font-weight: 800; }
        .tarjeta__nota { margin-top: 3px; color: var(--suave); font-size: .88rem; }

        .buscador { display: flex; gap: 8px; margin-top: 14px; }
        .buscador input { flex: 1; min-width: 0; height: 50px; padding: 0 14px; border: 1px solid var(--borde); border-radius: 13px; outline: 0; background: var(--superficie-2); color: var(--tinta); font: inherit; font-size: 1.1rem; font-weight: 700; letter-spacing: .06em; }
        .buscador input::placeholder { color: var(--suave); font-weight: 500; letter-spacing: 0; }
        .buscador input:focus { border-color: var(--marca); box-shadow: 0 0 0 3px color-mix(in srgb, var(--marca) 22%, transparent); }
        .buscador button { flex: none; height: 50px; padding: 0 20px; border: 0; border-radius: 13px; background: linear-gradient(135deg, var(--marca), var(--marca-fin)); color: #fff; font: inherit; font-weight: 700; cursor: pointer; }
        .buscador button:hover { filter: brightness(.94); }

        .aviso { margin-top: 12px; padding: 11px 13px; border-radius: 12px; background: color-mix(in srgb, var(--error) 12%, transparent); color: var(--error); font-size: .88rem; font-weight: 600; }

        .saludo { font-size: 1.3rem; font-weight: 800; letter-spacing: -.02em; }

        .sellos { display: flex; justify-content: space-between; gap: 6px; margin-top: 16px; }
        .sello { display: grid; flex: 1; place-items: center; max-width: 54px; aspect-ratio: 1; border: 2px dashed var(--borde); border-radius: 50%; color: var(--suave); font-size: .86rem; font-weight: 700; }
        .sello svg { width: 46%; height: 46%; }
        .sello.is-lleno { border: 0; background: linear-gradient(135deg, var(--marca), var(--marca-fin)); color: #fff; }
        .sello.is-premio { border-color: var(--marca); color: var(--marca); }
        .sello.is-premio.is-lleno { color: #fff; }
        .avance__texto { margin-top: 14px; font-size: .95rem; font-weight: 600; text-align: center; }

        .premio { display: flex; align-items: center; gap: 12px; margin-top: 14px; padding: 13px; border-radius: 14px; background: color-mix(in srgb, var(--marca) 12%, transparent); color: var(--marca); }
        .premio svg { flex: none; width: 26px; height: 26px; }
        .premio strong { display: block; font-size: .98rem; }
        .premio span { font-size: .84rem; }

        .cifras { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 16px; }
        .cifra { padding: 10px 6px; border-radius: 13px; background: var(--superficie-2); text-align: center; }
        .cifra strong { display: block; font-size: 1.35rem; font-weight: 800; line-height: 1.2; }
        .cifra span { display: block; margin-top: 2px; color: var(--suave); font-size: .72rem; line-height: 1.25; }

        .promo { margin-top: 12px; padding: 13px; border: 1px solid var(--borde); border-radius: 14px; }
        .promo__fila { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
        .promo__nombre { font-size: .95rem; font-weight: 700; }
        .promo__etiqueta { display: inline-block; margin-bottom: 4px; padding: 2px 8px; border-radius: 999px; background: color-mix(in srgb, var(--marca) 14%, transparent); color: var(--marca); font-size: .7rem; font-weight: 700; }
        .promo__descuento { flex: none; color: var(--marca); font-size: 1.05rem; font-weight: 800; white-space: nowrap; }
        .promo__texto { margin-top: 2px; color: var(--suave); font-size: .84rem; }
        .promo__codigo { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 10px; padding: 7px 7px 7px 12px; border-radius: 11px; background: var(--superficie-2); }
        .promo__codigo code { overflow: hidden; font-family: Consolas, Menlo, monospace; font-size: .92rem; font-weight: 700; text-overflow: ellipsis; }
        .promo__copiar { flex: none; min-height: 34px; padding: 0 12px; border: 0; border-radius: 9px; background: var(--superficie); color: var(--tinta); font: inherit; font-size: .78rem; font-weight: 700; cursor: pointer; }
        .promo__vence { margin-top: 7px; color: var(--suave); font-size: .76rem; }

        .pasos { display: grid; gap: 10px; margin-top: 12px; counter-reset: paso; list-style: none; }
        .pasos li { display: flex; align-items: flex-start; gap: 10px; font-size: .9rem; counter-increment: paso; }
        .pasos li::before { content: counter(paso); display: grid; flex: none; place-items: center; width: 24px; height: 24px; border-radius: 50%; background: color-mix(in srgb, var(--marca) 14%, transparent); color: var(--marca); font-size: .78rem; font-weight: 800; }

        footer { padding: 0 16px 28px; color: var(--suave); font-size: .8rem; text-align: center; }

        @media (max-width: 340px) {
            .buscador { flex-direction: column; }
            .buscador input, .buscador button { flex: none; width: 100%; }
        }

        @media (pointer: coarse) {
            .promo__copiar { min-height: 42px; }
        }
    </style>
</head>
<body>
    <header class="portada">
        <div class="portada__marca">
            <span class="portada__logo">
                @if ($company->logo_url)
                    <img src="{{ $company->logo_url }}" alt="">
                @else
                    {{ $iniciales }}
                @endif
            </span>
            <div>
                <strong>{{ $nombreEmpresa }}</strong>
                <span>Tus visitas y beneficios</span>
            </div>
        </div>
    </header>

    <main>
        <section class="tarjeta">
            <h1>Consulta tus visitas</h1>
            <p class="tarjeta__nota">Escribe tu DNI para ver cuánto te falta para tu visita gratis.</p>
            <form action="{{ route('portal.cliente.consultar') }}" method="POST" class="buscador" autocomplete="off">
                @csrf
                <input type="text" name="dni" value="{{ $dni }}" inputmode="numeric" maxlength="8" pattern="\d{8}" placeholder="Tu DNI" aria-label="DNI de 8 dígitos" title="DNI de 8 dígitos" autocomplete="off" required @unless ($cliente) autofocus @endunless>
                <button type="submit">Consultar</button>
            </form>
            @if ($searchError)
                <div class="aviso" role="alert">{{ $searchError }}</div>
            @endif
        </section>

        @if ($cliente)
            <section class="tarjeta" aria-label="Tus visitas">
                <div class="saludo">Hola, {{ $nombreCorto }}</div>

                <div class="sellos" role="img" aria-label="{{ $avance }} de {{ $requeridas }} visitas para tu visita gratis">
                    @for ($sello = 1; $sello <= $requeridas; $sello++)
                        <span class="sello {{ $sello <= $avance ? 'is-lleno' : '' }} {{ $sello === $requeridas ? 'is-premio' : '' }}">
                            @if ($sello <= $avance)
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/></svg>
                            @elseif ($sello === $requeridas)
                                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z"/></svg>
                            @else
                                {{ $sello }}
                            @endif
                        </span>
                    @endfor
                </div>

                @if ($cortesias > 0)
                    <div class="premio">
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z"/></svg>
                        <div>
                            <strong>{{ $cortesias === 1 ? '¡Tienes 1 visita gratis!' : '¡Tienes ' . $cortesias . ' visitas gratis!' }}</strong>
                            <span>Pídela en recepción en tu próxima visita.</span>
                        </div>
                    </div>
                @else
                    <p class="avance__texto">{{ $faltan === 1 ? 'Te falta 1 visita para tu visita gratis' : 'Te faltan ' . $faltan . ' visitas para tu visita gratis' }}</p>
                @endif

                <div class="cifras">
                    <div class="cifra"><strong>{{ $visitasPagadas + $visitasGratis }}</strong><span>Visitas en total</span></div>
                    <div class="cifra"><strong>{{ $visitasGratis }}</strong><span>Gratis usadas</span></div>
                    <div class="cifra"><strong>{{ $cortesias }}</strong><span>Gratis disponibles</span></div>
                </div>
            </section>

            @if ($promociones->isNotEmpty())
                <section class="tarjeta" aria-label="Tus promociones">
                    <h2>Tus promociones</h2>
                    @foreach ($promociones as $promo)
                        <article class="promo">
                            <div class="promo__fila">
                                <div>
                                    @if ($promo['is_personal'])
                                        <span class="promo__etiqueta">Solo para ti</span>
                                    @endif
                                    <div class="promo__nombre">{{ $promo['name'] }}</div>
                                </div>
                                <span class="promo__descuento">{{ $promo['discount_label'] }}</span>
                            </div>
                            @if ($promo['description'])
                                <p class="promo__texto">{{ $promo['description'] }}</p>
                            @endif
                            <div class="promo__codigo">
                                <code>{{ $promo['code'] }}</code>
                                <button type="button" class="promo__copiar" data-codigo="{{ $promo['code'] }}">Copiar</button>
                            </div>
                            @if ($promo['ends_at'])
                                <div class="promo__vence">Vence el {{ $promo['ends_at'] }}</div>
                            @endif
                        </article>
                    @endforeach
                </section>
            @endif
        @endif

        @unless ($cliente)
            <section class="tarjeta">
                <h2>¿Cómo funciona?</h2>
                <ol class="pasos">
                    <li>Da tu DNI en recepción cada vez que nos visites.</li>
                    <li>Cada visita pagada suma un sello.</li>
                    <li>Con {{ $requeridas }} sellos, tu siguiente visita es gratis.</li>
                </ol>
            </section>
        @endunless
    </main>

    <footer>
        {{ collect([$nombreEmpresa, $company->phone, $company->address])->filter()->implode(' · ') }}
    </footer>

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
