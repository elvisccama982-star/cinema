@php
    $promotion = $promotion ?? null;
    $selectedDiscountType = old('discount_type', $promotion->discount_type ?? 'percentage');
    $selectedScope = old('applies_to', $promotion->applies_to ?? 'services');
    $selectedClientId = (string) old('target_cliente_id', $promotion->target_cliente_id ?? '');
    // Si se volvió con errores, respetar lo enviado (el hidden manda 0 cuando se desmarca)
    $isActive = (bool) old('active', $promotion->active ?? true);
    $usos = $promotion ? $promotion->redemptions()->count() : 0;
    $fmtDate = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('Y-m-d\TH:i') : '';
    $scopes = [
        'services' => ['icon' => 'fa-film', 'label' => 'Servicios', 'desc' => 'Alquiler de salas'],
        'sales' => ['icon' => 'fa-shopping-bag', 'label' => 'Ventas', 'desc' => 'Productos y confitería'],
        'both' => ['icon' => 'fa-layer-group', 'label' => 'Ambos', 'desc' => 'Servicios y ventas'],
    ];
@endphp

<style>
    .pf { max-width: 1180px; margin: 0 auto; padding: 22px 16px 40px; }
    .pf-crumb { display: flex; align-items: center; gap: 6px; margin-bottom: 6px; color: var(--hp-muted); font-size: .76rem; }
    .pf .pf-crumb a { color: var(--hp-muted); text-decoration: none; }
    .pf .pf-crumb a:hover { color: var(--hp-primary); }
    .pf-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
    .pf-title { margin: 0; color: var(--hp-ink); font-size: 1.45rem; font-weight: 800; }
    .pf-sub { margin: 4px 0 0; color: var(--hp-muted); font-size: .84rem; }

    .pf-grid { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 20px; align-items: start; }
    .pf-main { display: flex; flex-direction: column; gap: 18px; min-width: 0; }

    .pf-card { border: 1px solid var(--hp-border); border-radius: var(--hp-radius-lg, 18px); background: var(--hp-surface); box-shadow: var(--hp-shadow); }
    .pf-card-head { display: flex; align-items: center; gap: 10px; padding: 16px 20px; border-bottom: 1px solid var(--hp-border); }
    .pf-card-head h2 { margin: 0; color: var(--hp-ink); font-size: .92rem; font-weight: 800; }
    .pf-card-head p { margin: 1px 0 0; color: var(--hp-muted); font-size: .74rem; }
    .pf-card-icon {
        flex: 0 0 32px; width: 32px; height: 32px;
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 9px; background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary); font-size: .82rem;
    }
    .pf-card-body { padding: 18px 20px; }

    .pf-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 16px; }
    .pf-full { grid-column: 1 / -1; }
    .pf label, .pf .pf-label { display: block; margin-bottom: 6px; color: var(--hp-ink); font-size: .76rem; font-weight: 700; }
    .pf label .pf-opt { color: var(--hp-muted); font-weight: 500; }
    .pf-hint { margin-top: 5px; color: var(--hp-muted); font-size: .71rem; }
    .pf-error { margin-top: 5px; color: var(--hp-danger); font-size: .73rem; font-weight: 600; }

    .pf-input {
        width: 100%; height: 44px; padding: 0 12px;
        border: 1px solid var(--hp-border); border-radius: 10px;
        background: var(--hp-surface); color: var(--hp-ink); font-size: .88rem; outline: 0;
        transition: border-color var(--hp-motion), box-shadow var(--hp-motion);
    }
    textarea.pf-input { height: auto; min-height: 76px; padding: 10px 12px; resize: vertical; }
    .pf-input:focus { border-color: var(--hp-primary); box-shadow: var(--hp-focus); }
    .pf-input.is-invalid { border-color: var(--hp-danger); }
    .pf-input:disabled { background: var(--hp-surface-2); color: var(--hp-muted); cursor: not-allowed; }
    .pf-input::placeholder { color: var(--hp-muted); opacity: .7; }

    .pf-code-wrap { display: flex; gap: 8px; }
    .pf-code { min-width: 0; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-weight: 800; letter-spacing: .03em; text-transform: uppercase; }
    .pf-fields.pf-fields--code { grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); }
    .pf .pf-ghost-btn {
        flex: 0 0 auto; display: inline-flex; align-items: center; gap: 6px; height: 44px; padding: 0 12px;
        border: 1px solid var(--hp-border); border-radius: 10px; background: var(--hp-surface-2);
        color: var(--hp-ink); font-size: .76rem; font-weight: 700; cursor: pointer;
    }
    .pf .pf-ghost-btn:hover { border-color: var(--hp-primary); color: var(--hp-primary); }
    .pf-counter { float: right; color: var(--hp-muted); font-size: .68rem; font-weight: 600; }

    .pf-adorn { position: relative; }
    .pf-adorn span { position: absolute; top: 50%; transform: translateY(-50%); color: var(--hp-muted); font-size: .8rem; font-weight: 800; pointer-events: none; }
    .pf-adorn .pre { left: 12px; }
    .pf-adorn .suf { right: 12px; }
    .pf-adorn.has-pre .pf-input { padding-left: 36px; }
    .pf-adorn.has-suf .pf-input { padding-right: 34px; }

    .pf-segment { display: inline-flex; gap: 4px; margin-bottom: 16px; padding: 4px; border-radius: 12px; background: var(--hp-surface-2); border: 1px solid var(--hp-border); }
    .pf .pf-segment button {
        display: inline-flex; align-items: center; gap: 7px; min-height: 36px; padding: 0 14px;
        border: 0; border-radius: 9px; background: transparent; color: var(--hp-muted); font-size: .8rem; font-weight: 700; cursor: pointer;
    }
    .pf .pf-segment button.active { background: var(--hp-surface); color: var(--hp-primary); box-shadow: 0 1px 3px rgba(15, 23, 42, .1); }

    .pf-scopes { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
    .pf-scope { position: relative; margin: 0 !important; cursor: pointer; }
    .pf-scope input { position: absolute; opacity: 0; pointer-events: none; }
    .pf-scope-box {
        display: flex; align-items: center; gap: 10px; height: 100%; padding: 12px;
        border: 1px solid var(--hp-border); border-radius: 12px; background: var(--hp-surface);
        transition: border-color var(--hp-motion), background var(--hp-motion);
    }
    .pf-scope-box i { flex: 0 0 32px; width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: 9px; background: var(--hp-surface-2); color: var(--hp-muted); }
    .pf-scope-box strong { display: block; color: var(--hp-ink); font-size: .82rem; }
    .pf-scope-box small { display: block; color: var(--hp-muted); font-size: .7rem; font-weight: 500; }
    .pf-scope input:checked + .pf-scope-box { border-color: var(--hp-primary); background: var(--hp-accent-soft); }
    .pf-scope input:checked + .pf-scope-box i { background: var(--hp-primary); color: #fff; }
    .pf-scope input:focus-visible + .pf-scope-box { box-shadow: var(--hp-focus); }

    /* Vista previa tipo ticket */
    .pf-side { position: sticky; top: calc(var(--hp-header-height, 70px) + 16px); display: flex; flex-direction: column; gap: 16px; }
    .pf-ticket { overflow: hidden; border-radius: var(--hp-radius-lg, 18px); background: linear-gradient(135deg, var(--hp-primary), var(--hp-primary-dark)); color: #fff; box-shadow: var(--hp-shadow); }
    .pf-ticket-top { padding: 18px 20px 16px; }
    .pf-ticket-label { font-size: .66rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; opacity: .8; }
    .pf-ticket-code { margin: 6px 0 2px; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 1.7rem; font-weight: 800; letter-spacing: .1em; overflow-wrap: anywhere; }
    .pf-ticket-name { font-size: .82rem; opacity: .9; overflow-wrap: anywhere; }
    .pf-ticket-cut { position: relative; height: 0; border-top: 2px dashed rgba(255, 255, 255, .35); margin: 0 14px; }
    .pf-ticket-cut::before, .pf-ticket-cut::after { content: ''; position: absolute; top: -11px; width: 20px; height: 20px; border-radius: 50%; background: var(--hp-body-bg); }
    .pf-ticket-cut::before { left: -24px; }
    .pf-ticket-cut::after { right: -24px; }
    .pf-ticket-bottom { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; padding: 14px 20px 18px; }
    .pf-ticket-value { font-size: 1.6rem; font-weight: 800; line-height: 1; font-variant-numeric: tabular-nums; }
    .pf-ticket-value small { font-size: .78rem; font-weight: 700; opacity: .85; }
    .pf-ticket-scope { padding: 4px 10px; border-radius: 999px; background: rgba(255, 255, 255, .18); font-size: .7rem; font-weight: 800; white-space: nowrap; }

    .pf-status { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 18px; }
    .pf-status strong { display: block; color: var(--hp-ink); font-size: .84rem; }
    .pf-status small { color: var(--hp-muted); font-size: .72rem; }
    .pf-switch { position: relative; flex: 0 0 auto; width: 46px; height: 26px; margin: 0 !important; cursor: pointer; }
    .pf-switch input { position: absolute; opacity: 0; }
    .pf-switch span { position: absolute; inset: 0; border-radius: 999px; background: var(--hp-border); transition: background var(--hp-motion); }
    .pf-switch span::after { content: ''; position: absolute; top: 3px; left: 3px; width: 20px; height: 20px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .2); transition: transform var(--hp-motion); }
    .pf-switch input:checked + span { background: var(--hp-success); }
    .pf-switch input:checked + span::after { transform: translateX(20px); }
    .pf-switch input:focus-visible + span { box-shadow: var(--hp-focus); }

    .pf-rules { margin: 0; padding: 4px 18px 6px; list-style: none; }
    .pf-rules li { display: flex; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px dashed var(--hp-border); font-size: .78rem; }
    .pf-rules li:last-child { border-bottom: 0; }
    .pf-rules span:first-child { color: var(--hp-muted); }
    .pf-rules span:last-child { color: var(--hp-ink); font-weight: 700; text-align: right; overflow-wrap: anywhere; }

    .pf-example { margin: 0 18px 16px; padding: 12px 14px; border-radius: 12px; background: var(--hp-surface-2); font-size: .76rem; color: var(--hp-muted); }
    .pf-example strong { color: var(--hp-ink); font-variant-numeric: tabular-nums; }
    .pf-example .ok { color: var(--hp-success); }

    .pf-actions { display: flex; gap: 10px; justify-content: flex-end; }
    .pf .pf-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 44px; padding: 0 20px;
        border: 1px solid var(--hp-border); border-radius: 11px; background: var(--hp-surface); color: var(--hp-ink);
        font-size: .86rem; font-weight: 700; text-decoration: none !important; cursor: pointer;
    }
    .pf .pf-btn:hover { color: var(--hp-ink); filter: brightness(.97); }
    .pf .pf-btn-primary { flex: 1; border-color: var(--hp-primary); background: var(--hp-primary); color: #fff; }
    .pf .pf-btn-primary:hover { color: #fff; }
    .pf .pf-btn-primary[disabled] { opacity: .7; cursor: wait; }

    .pf-alert { display: flex; gap: 10px; margin-bottom: 16px; padding: 12px 14px; border-radius: 12px; background: var(--hp-danger-soft); color: var(--hp-danger); font-size: .8rem; }
    .pf-alert ul { margin: 4px 0 0; padding-left: 16px; }
    .pf-warn { margin-top: 6px; color: var(--hp-warning); font-size: .72rem; font-weight: 600; }

    @media (max-width: 991.98px) {
        .pf-grid { grid-template-columns: 1fr; }
        .pf-side { position: static; }
    }
    @media (max-width: 575.98px) {
        .pf-fields, .pf-fields.pf-fields--code, .pf-scopes { grid-template-columns: 1fr; }
        .pf-card-body { padding: 16px; }
        .pf-segment { display: flex; }
        .pf .pf-segment button { flex: 1; justify-content: center; }
    }
</style>

<div class="pf">
    <div class="pf-crumb">
        <a href="{{ route('promotions.index') }}"><i class="fas fa-arrow-left mr-1"></i> Promociones</a>
        <span>/</span>
        <span>{{ $promotion ? $promotion->code : 'Nuevo cupón' }}</span>
    </div>
    <div class="pf-head">
        <div>
            <h1 class="pf-title">{{ $promotion ? 'Editar cupón' : 'Nuevo cupón de descuento' }}</h1>
            <p class="pf-sub">
                @if ($promotion)
                    Usado {{ $usos }} {{ $usos === 1 ? 'vez' : 'veces' }}{{ $promotion->usage_limit ? ' de ' . $promotion->usage_limit : '' }}.
                @else
                    Define el código, el descuento y cuándo se puede usar en caja.
                @endif
            </p>
        </div>
    </div>

    @if ($errors->any())
        <div class="pf-alert" role="alert">
            <i class="fas fa-exclamation-circle mt-1"></i>
            <div>
                <strong>Revisa los datos antes de guardar:</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        </div>
    @endif

    <input type="hidden" name="discount_type" id="discount_type" value="{{ $selectedDiscountType }}">

    <div class="pf-grid">
        <div class="pf-main">
            {{-- Cupón --}}
            <section class="pf-card">
                <div class="pf-card-head">
                    <span class="pf-card-icon"><i class="fas fa-ticket-alt"></i></span>
                    <div>
                        <h2>Cupón</h2>
                        <p>El código es lo que el cliente dicta en caja.</p>
                    </div>
                </div>
                <div class="pf-card-body">
                    <div class="pf-fields pf-fields--code">
                        <div>
                            <label for="code">Código</label>
                            <div class="pf-code-wrap">
                                <input type="text" name="code" id="code" maxlength="30" autocomplete="off" spellcheck="false"
                                       class="pf-input pf-code @error('code') is-invalid @enderror"
                                       value="{{ old('code', $promotion->code ?? '') }}" placeholder="CINE10" required>
                                <button type="button" class="pf-ghost-btn" id="generar-codigo" title="Generar un código a partir del nombre y el descuento">
                                    <i class="fas fa-magic"></i> Generar
                                </button>
                            </div>
                            @error('code')<div class="pf-error">{{ $message }}</div>@else<div class="pf-hint">Solo letras y números, sin espacios.</div>@enderror
                        </div>
                        <div>
                            <label for="name">Nombre interno</label>
                            <input type="text" name="name" id="name" maxlength="120"
                                   class="pf-input @error('name') is-invalid @enderror"
                                   value="{{ old('name', $promotion->name ?? '') }}" placeholder="Promo fin de semana" required>
                            @error('name')<div class="pf-error">{{ $message }}</div>@else<div class="pf-hint">Para reconocerla en el listado.</div>@enderror
                        </div>
                        <div class="pf-full">
                            <label for="description">Descripción <span class="pf-opt">(opcional)</span> <span class="pf-counter" id="desc-counter">0/500</span></label>
                            <textarea name="description" id="description" maxlength="500" rows="2"
                                      class="pf-input @error('description') is-invalid @enderror"
                                      placeholder="Ej.: válido de viernes a domingo en funciones de noche.">{{ old('description', $promotion->description ?? '') }}</textarea>
                            @error('description')<div class="pf-error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </section>

            {{-- Descuento --}}
            <section class="pf-card">
                <div class="pf-card-head">
                    <span class="pf-card-icon"><i class="fas fa-percent"></i></span>
                    <div>
                        <h2>Descuento</h2>
                        <p>Cuánto se descuenta y en qué tipo de operación.</p>
                    </div>
                </div>
                <div class="pf-card-body">
                    <div class="pf-segment" role="radiogroup" aria-label="Tipo de descuento">
                        <button type="button" data-discount-tab="percentage" role="radio" class="{{ $selectedDiscountType === 'percentage' ? 'active' : '' }}">
                            <i class="fas fa-percent"></i> Porcentaje
                        </button>
                        <button type="button" data-discount-tab="fixed" role="radio" class="{{ $selectedDiscountType === 'fixed' ? 'active' : '' }}">
                            <i class="fas fa-coins"></i> Monto fijo (S/)
                        </button>
                    </div>

                    <div class="pf-fields">
                        <div>
                            <label for="discount_value">Valor del descuento</label>
                            <div class="pf-adorn" id="discount-adorn">
                                <span class="pre">S/</span>
                                <input type="number" name="discount_value" id="discount_value" step="0.01" min="0.01" inputmode="decimal"
                                       class="pf-input @error('discount_value') is-invalid @enderror"
                                       value="{{ old('discount_value', $promotion->discount_value ?? '') }}" placeholder="10" required>
                                <span class="suf">%</span>
                            </div>
                            @error('discount_value')<div class="pf-error">{{ $message }}</div>@enderror
                            <div class="pf-warn" id="discount-warn" hidden></div>
                        </div>
                        <div>
                            <label for="max_discount">Tope máximo <span class="pf-opt">(opcional)</span></label>
                            <div class="pf-adorn has-pre">
                                <span class="pre">S/</span>
                                <input type="number" name="max_discount" id="max_discount" step="0.01" min="0" inputmode="decimal"
                                       class="pf-input @error('max_discount') is-invalid @enderror"
                                       value="{{ old('max_discount', $promotion->max_discount ?? '') }}" placeholder="Sin tope">
                            </div>
                            @error('max_discount')<div class="pf-error">{{ $message }}</div>@else<div class="pf-hint" id="max-hint">Límite en soles para un descuento por porcentaje.</div>@enderror
                        </div>

                        <div class="pf-full">
                            <span class="pf-label">Se puede usar en</span>
                            <div class="pf-scopes">
                                @foreach ($scopes as $value => $scope)
                                    <label class="pf-scope">
                                        <input type="radio" name="applies_to" value="{{ $value }}" @checked($selectedScope === $value)>
                                        <span class="pf-scope-box">
                                            <i class="fas {{ $scope['icon'] }}"></i>
                                            <span><strong>{{ $scope['label'] }}</strong><small>{{ $scope['desc'] }}</small></span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('applies_to')<div class="pf-error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </section>

            {{-- Condiciones --}}
            <section class="pf-card">
                <div class="pf-card-head">
                    <span class="pf-card-icon"><i class="fas fa-sliders-h"></i></span>
                    <div>
                        <h2>Condiciones <span class="pf-opt" style="font-weight:500;color:var(--hp-muted)">(todas opcionales)</span></h2>
                        <p>Déjalas vacías si el cupón no tiene restricciones.</p>
                    </div>
                </div>
                <div class="pf-card-body">
                    <div class="pf-fields">
                        <div>
                            <label for="min_amount">Compra mínima</label>
                            <div class="pf-adorn has-pre">
                                <span class="pre">S/</span>
                                <input type="number" name="min_amount" id="min_amount" step="0.01" min="0" inputmode="decimal"
                                       class="pf-input @error('min_amount') is-invalid @enderror"
                                       value="{{ old('min_amount', $promotion->min_amount ?? '') }}" placeholder="Sin mínimo">
                            </div>
                            @error('min_amount')<div class="pf-error">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label for="usage_limit">Límite de usos</label>
                            <input type="number" name="usage_limit" id="usage_limit" min="1" step="1" inputmode="numeric"
                                   class="pf-input @error('usage_limit') is-invalid @enderror"
                                   value="{{ old('usage_limit', $promotion->usage_limit ?? '') }}" placeholder="Ilimitado">
                            @error('usage_limit')<div class="pf-error">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label for="starts_at">Válido desde</label>
                            <input type="datetime-local" name="starts_at" id="starts_at"
                                   class="pf-input @error('starts_at') is-invalid @enderror"
                                   value="{{ old('starts_at', $fmtDate($promotion->starts_at ?? null)) }}">
                            @error('starts_at')<div class="pf-error">{{ $message }}</div>@else<div class="pf-hint">Vacío: desde ahora.</div>@enderror
                        </div>
                        <div>
                            <label for="ends_at">Válido hasta</label>
                            <input type="datetime-local" name="ends_at" id="ends_at"
                                   class="pf-input @error('ends_at') is-invalid @enderror"
                                   value="{{ old('ends_at', $fmtDate($promotion->ends_at ?? null)) }}">
                            @error('ends_at')<div class="pf-error">{{ $message }}</div>@else<div class="pf-hint">Vacío: sin fecha de fin.</div>@enderror
                        </div>
                        <div class="pf-full">
                            <label for="target_cliente_id">Exclusivo para un cliente</label>
                            <select name="target_cliente_id" id="target_cliente_id" class="pf-input @error('target_cliente_id') is-invalid @enderror">
                                <option value="">Cualquier cliente</option>
                                @foreach ($clientes as $cliente)
                                    @php
                                        $clienteLabel = trim((string) ($cliente->nombre_completo ?: $cliente->nombre)) . ($cliente->dni ? ' · DNI ' . $cliente->dni : '');
                                    @endphp
                                    <option value="{{ $cliente->id }}" @selected($selectedClientId === (string) $cliente->id)>{{ $clienteLabel }}</option>
                                @endforeach
                            </select>
                            @error('target_cliente_id')<div class="pf-error">{{ $message }}</div>@else<div class="pf-hint">Solo ese cliente podrá canjearlo (se valida por su DNI).</div>@enderror
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <aside class="pf-side" aria-label="Vista previa del cupón">
            <div class="pf-ticket">
                <div class="pf-ticket-top">
                    <div class="pf-ticket-label">Cupón de descuento</div>
                    <div class="pf-ticket-code" id="pv-code">CÓDIGO</div>
                    <div class="pf-ticket-name" id="pv-name">Nombre de la promoción</div>
                </div>
                <div class="pf-ticket-cut" aria-hidden="true"></div>
                <div class="pf-ticket-bottom">
                    <div class="pf-ticket-value" id="pv-value">—</div>
                    <span class="pf-ticket-scope" id="pv-scope">Servicios</span>
                </div>
            </div>

            <div class="pf-card">
                <div class="pf-status">
                    <div>
                        <strong id="pv-status">Activo</strong>
                        <small id="pv-status-hint">Se puede canjear en caja.</small>
                    </div>
                    {{-- El hidden envía 0 cuando el switch está apagado (si no, el servidor asumía "activo") --}}
                    <input type="hidden" name="active" value="0">
                    <label class="pf-switch" title="Activar o pausar el cupón">
                        <input type="checkbox" id="active" name="active" value="1" @checked($isActive) aria-label="Cupón activo">
                        <span></span>
                    </label>
                </div>
                <ul class="pf-rules">
                    <li><span>Compra mínima</span><span id="pv-min">Sin mínimo</span></li>
                    <li><span>Tope</span><span id="pv-max">Sin tope</span></li>
                    <li><span>Usos</span><span id="pv-uses">Ilimitados</span></li>
                    <li><span>Vigencia</span><span id="pv-dates">Desde ahora, sin fin</span></li>
                    <li><span>Cliente</span><span id="pv-client">Cualquiera</span></li>
                </ul>
                <div class="pf-example" id="pv-example">Ingresa el valor del descuento para ver un ejemplo.</div>
            </div>

            <div class="pf-actions">
                <a href="{{ route('promotions.index') }}" class="pf-btn">Cancelar</a>
                <button type="submit" class="pf-btn pf-btn-primary" id="pf-submit">
                    <i class="fas fa-save"></i> {{ $promotion ? 'Guardar cambios' : 'Crear cupón' }}
                </button>
            </div>
        </aside>
    </div>
</div>

<script>
(() => {
    const $ = (id) => document.getElementById(id);
    const form = $('code')?.form;
    const typeInput = $('discount_type');
    const valueInput = $('discount_value');
    const maxInput = $('max_discount');
    const adorn = $('discount-adorn');
    const scopeLabels = { services: 'Servicios', sales: 'Ventas', both: 'Servicios y ventas' };
    const money = (n) => 'S/ ' + (Math.round(n * 100) / 100).toFixed(2);
    const num = (el) => { const v = parseFloat(el?.value); return isNaN(v) ? null : v; };
    const fmtDate = (v) => {
        if (!v) return null;
        const d = new Date(v);
        return isNaN(d) ? null : d.toLocaleString('es-PE', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    };

    function setType(type) {
        typeInput.value = type;
        document.querySelectorAll('[data-discount-tab]').forEach((b) => {
            const on = b.dataset.discountTab === type;
            b.classList.toggle('active', on);
            b.setAttribute('aria-checked', on ? 'true' : 'false');
        });
        const pct = type === 'percentage';
        adorn.classList.toggle('has-pre', !pct);
        adorn.classList.toggle('has-suf', pct);
        adorn.querySelector('.pre').hidden = pct;
        adorn.querySelector('.suf').hidden = !pct;
        valueInput.max = pct ? '100' : '';
        valueInput.placeholder = pct ? '10' : '5.00';
        // El tope solo tiene sentido con porcentaje
        maxInput.disabled = !pct;
        if (!pct) maxInput.value = '';
        const hint = $('max-hint');
        if (hint) hint.textContent = pct ? 'Límite en soles para un descuento por porcentaje.' : 'No aplica a montos fijos.';
        render();
    }

    function render() {
        const code = $('code').value.trim().toUpperCase();
        $('pv-code').textContent = code || 'CÓDIGO';
        $('pv-name').textContent = $('name').value.trim() || 'Nombre de la promoción';

        const pct = typeInput.value === 'percentage';
        const value = num(valueInput);
        const max = num(maxInput);
        const min = num($('min_amount'));
        const uses = num($('usage_limit'));

        $('pv-value').innerHTML = value
            ? (pct ? value + '% <small>de descuento</small>' : money(value) + ' <small>de descuento</small>')
            : '—';

        const scope = document.querySelector('input[name="applies_to"]:checked')?.value || 'services';
        $('pv-scope').textContent = scopeLabels[scope];

        $('pv-min').textContent = min ? money(min) : 'Sin mínimo';
        $('pv-max').textContent = pct && max ? money(max) : (pct ? 'Sin tope' : 'No aplica');
        $('pv-uses').textContent = uses ? uses + (uses === 1 ? ' uso' : ' usos') : 'Ilimitados';

        const from = fmtDate($('starts_at').value);
        const to = fmtDate($('ends_at').value);
        $('pv-dates').textContent = (from ? 'Desde ' + from : 'Desde ahora') + (to ? ' hasta ' + to : ', sin fin');

        const client = $('target_cliente_id');
        $('pv-client').textContent = client.value ? client.options[client.selectedIndex].text : 'Cualquiera';

        const active = $('active').checked;
        $('pv-status').textContent = active ? 'Activo' : 'Pausado';
        $('pv-status-hint').textContent = active ? 'Se puede canjear en caja.' : 'Guardado, pero no se podrá canjear.';

        // Advertencias rápidas
        const warn = $('discount-warn');
        let warning = '';
        if (value && pct && value > 100) warning = 'Un porcentaje no puede superar el 100 %.';
        else if (value && !pct && min && value >= min) warning = 'El descuento iguala o supera la compra mínima: el cliente podría pagar S/ 0.00.';
        warn.textContent = warning;
        warn.hidden = !warning;

        // Ejemplo de cálculo con una compra de referencia
        const example = $('pv-example');
        if (!value) {
            example.textContent = 'Ingresa el valor del descuento para ver un ejemplo.';
        } else {
            const base = Math.max(min || 0, 30);
            let discount = pct ? base * value / 100 : value;
            if (pct && max) discount = Math.min(discount, max);
            discount = Math.min(discount, base);
            example.innerHTML = 'Con una compra de <strong>' + money(base) + '</strong> se descuentan <strong>'
                + money(discount) + '</strong> y el cliente paga <strong class="ok">' + money(base - discount) + '</strong>.';
        }

        $('desc-counter').textContent = $('description').value.length + '/500';
    }

    document.querySelectorAll('[data-discount-tab]').forEach((b) => b.addEventListener('click', () => setType(b.dataset.discountTab)));

    // Código: mayúsculas, sin espacios ni caracteres raros
    $('code').addEventListener('input', function () {
        const pos = this.selectionStart;
        const clean = this.value.toUpperCase().replace(/[^A-Z0-9_-]/g, '');
        if (clean !== this.value) { this.value = clean; this.setSelectionRange(pos, pos); }
    });

    $('generar-codigo').addEventListener('click', () => {
        const base = $('name').value.normalize('NFD').replace(/[̀-ͯ]/g, '').toUpperCase().replace(/[^A-Z0-9 ]/g, '')
            .split(/\s+/).filter((w) => w.length > 2).map((w) => w.slice(0, 5)).join('').slice(0, 10) || 'PROMO';
        const value = num(valueInput);
        $('code').value = (base + (value ? Math.round(value) : Math.floor(Math.random() * 90 + 10))).slice(0, 30);
        render();
        $('code').focus();
    });

    form?.addEventListener('input', render);
    form?.addEventListener('change', render);
    form?.addEventListener('submit', () => {
        const btn = $('pf-submit');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando…';
    });

    setType(typeInput.value || 'percentage');
})();
</script>
