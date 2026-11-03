@extends('layouts.admin')

@section('title', 'Detalle del Producto')

@section('content_header')
<div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:10px">
    <div>
        <h1 class="mb-1" style="font-size:1.3rem;font-weight:600">Detalle del producto</h1>
        <p class="text-muted mb-0" style="font-size:13px">Ficha completa, stock y movimientos recientes.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        @can('products.view')
        <a href="{{ route('inventario.kardex', ['producto_id' => $producto->id]) }}"
           style="height:32px;padding:0 14px;border-radius:7px;font-size:13px;font-weight:500;border:0.5px solid var(--hp-border);background:var(--hp-surface);color:var(--hp-muted);display:inline-flex;align-items:center;gap:6px;text-decoration:none">
            <i class="fas fa-history"></i> Kardex
        </a>
        @endcan
        @can('products.edit')
        <a href="{{ route('productos.edit', $producto->id) }}"
           style="height:32px;padding:0 14px;border-radius:7px;font-size:13px;font-weight:500;border:0.5px solid #22c55e;background:#22c55e;color:#fff;display:inline-flex;align-items:center;gap:6px;text-decoration:none">
            <i class="fas fa-edit"></i> Editar
        </a>
        @endcan
        <a href="{{ route('productos.index') }}"
           style="height:32px;padding:0 14px;border-radius:7px;font-size:13px;font-weight:500;border:0.5px solid var(--hp-border);background:var(--hp-surface);color:var(--hp-muted);display:inline-flex;align-items:center;gap:6px;text-decoration:none">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>
</div>
@stop

@section('content')
<style>
.pd-layout { display:grid; grid-template-columns:280px 1fr; gap:.75rem; align-items:start; }
@media(max-width:992px){ .pd-layout{ grid-template-columns:1fr; } }

.pd-card { background:var(--hp-surface); border:0.5px solid var(--hp-border); border-radius:10px; margin-bottom:.75rem; overflow:hidden; }
.pd-card-title { font-size:10px; font-weight:600; color:var(--hp-muted); text-transform:uppercase; letter-spacing:.07em; display:flex; align-items:center; gap:5px; padding:.75rem 1rem; border-bottom:0.5px solid var(--hp-border); margin:0; }
.pd-card-body { padding:1rem; }

/* Image */
.pd-img-wrap { width:100%; aspect-ratio:1; display:flex; align-items:center; justify-content:center; background:var(--hp-surface-2); border-radius:0; overflow:hidden; }
.pd-img-wrap img { width:100%; height:100%; object-fit:contain; }
.pd-img-empty { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px; color:#c8c6be; font-size:12px; width:100%; padding:2rem; }

/* Stock bar */
.pd-stock-bar { height:8px; border-radius:999px; background:#f1efe8; overflow:hidden; margin:6px 0; }
.pd-stock-fill { height:100%; border-radius:999px; transition:width .4s ease; }
.pd-stock-fill.green  { background:#22c55e; }
.pd-stock-fill.amber  { background:#f59e0b; }
.pd-stock-fill.red    { background:#ef4444; }

/* Stat mini */
.pd-stat-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
.pd-stat { background:var(--hp-surface-2); border-radius:8px; padding:10px 12px; }
.pd-stat .s-label { font-size:10px; color:var(--hp-muted); margin-bottom:3px; }
.pd-stat .s-val { font-size:14px; font-weight:600; color:var(--hp-ink); }

/* Badges */
.pd-badge { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
.pd-badge.green  { background:var(--hp-success-soft); color:var(--hp-success); }
.pd-badge.amber  { background:var(--hp-warning-soft); color:var(--hp-warning); }
.pd-badge.red    { background:var(--hp-danger-soft); color:var(--hp-danger); }
.pd-badge.blue   { background:var(--hp-info-soft); color:var(--hp-info); }
.pd-badge.gray   { background:#f1efe8; color:var(--hp-muted); }

/* Info rows */
.pd-info-row { display:flex; justify-content:space-between; align-items:center; padding:8px 0; border-bottom:0.5px solid #f0ede8; font-size:13px; }
.pd-info-row:last-child { border-bottom:none; }
.pd-info-label { color:var(--hp-muted); font-size:11px; }
.pd-info-val { font-weight:500; color:var(--hp-ink); text-align:right; }

/* Price table */
.pd-price-row { display:flex; justify-content:space-between; align-items:center; padding:7px 0; border-bottom:0.5px solid #f0ede8; }
.pd-price-row:last-child { border-bottom:none; }
.pd-price-label { font-size:12px; color:var(--hp-muted); }
.pd-price-val { font-size:13px; font-weight:600; color:var(--hp-ink); }
.pd-price-val.green { color:var(--hp-success); }

/* Kardex table */
.pd-table { width:100%; border-collapse:collapse; font-size:12px; }
.pd-table thead th { font-size:10px; font-weight:600; color:var(--hp-muted); text-transform:uppercase; letter-spacing:.06em; padding:8px 12px; border-bottom:0.5px solid var(--hp-border); white-space:nowrap; }
.pd-table tbody td { padding:8px 12px; border-bottom:0.5px solid #f0ede8; vertical-align:middle; }
.pd-table tbody tr:last-child td { border-bottom:none; }
.pd-table tbody tr:hover td { background:var(--hp-surface-2); }

/* QR btn */
.pd-qr-btn { height:28px; padding:0 12px; border-radius:6px; font-size:11px; font-weight:500; border:0.5px solid var(--hp-border); background:var(--hp-surface); color:var(--hp-muted); display:inline-flex; align-items:center; gap:5px; cursor:pointer; transition:background .15s; }
.pd-qr-btn:hover { background:var(--hp-success-soft); border-color:#22c55e; color:var(--hp-success); }

/* Modal */
.pd-modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,.4); z-index:1050; display:none; align-items:center; justify-content:center; }
.pd-modal-overlay.open { display:flex; }
.pd-modal { background:var(--hp-surface); border-radius:12px; width:320px; overflow:hidden; border:0.5px solid var(--hp-border); }
.pd-modal-header { padding:.75rem 1rem; border-bottom:0.5px solid var(--hp-border); display:flex; align-items:center; justify-content:space-between; }
.pd-modal-title { font-size:13px; font-weight:600; color:var(--hp-ink); }
.pd-modal-close { background:none; border:none; color:var(--hp-muted); cursor:pointer; font-size:16px; padding:0; line-height:1; }
.pd-modal-body { padding:1.25rem; text-align:center; }
.pd-modal-footer { padding:.75rem 1rem; border-top:0.5px solid var(--hp-border); display:flex; justify-content:flex-end; gap:8px; }
.btn-pd-dl { height:30px; padding:0 12px; border-radius:6px; font-size:12px; font-weight:500; border:0.5px solid #22c55e; background:#22c55e; color:#fff; display:inline-flex; align-items:center; gap:5px; cursor:pointer; }
.btn-pd-close { height:30px; padding:0 12px; border-radius:6px; font-size:12px; font-weight:500; border:0.5px solid var(--hp-border); background:var(--hp-surface); color:var(--hp-muted); cursor:pointer; }
</style>

<div class="pd-layout">

    {{-- ── Sidebar ── --}}
    <div>

        {{-- Imagen --}}
        <div class="pd-card">
            <div class="pd-card-title"><i class="fas fa-image"></i> Imagen del producto</div>
            <div class="pd-img-wrap">
                @if($producto->imagen)
                    <img src="{{ asset('storage/' . $producto->imagen) }}" alt="{{ $producto->nombre }}">
                @else
                    <div class="pd-img-empty">
                        <i class="fas fa-box-open" style="font-size:36px"></i>
                        <span>Sin imagen disponible</span>
                    </div>
                @endif
            </div>
            <div class="pd-card-body" style="padding:.75rem 1rem">
                <button class="pd-qr-btn" onclick="openQr()">
                    <i class="fas fa-qrcode"></i> Ver código QR
                </button>
            </div>
        </div>

        {{-- Stock --}}
        <div class="pd-card">
            <div class="pd-card-title"><i class="fas fa-boxes"></i> Gestión de stock</div>
            <div class="pd-card-body">
                @php
                    $max = $producto->stock_maximo ?: 100;
                    $pct = min(($producto->stock / $max) * 100, 100);
                    $color = $pct < 20 ? 'red' : ($pct < 50 ? 'amber' : 'green');
                @endphp

                <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:4px">
                    <span style="font-size:11px;color:var(--hp-muted)">Nivel de stock</span>
                    <span style="font-size:18px;font-weight:600;color:var(--hp-ink)">{{ $producto->stock }}
                        <span style="font-size:11px;font-weight:400;color:var(--hp-muted)">uds.</span>
                    </span>
                </div>
                <div class="pd-stock-bar">
                    <div class="pd-stock-fill {{ $color }}" style="width:{{ $pct }}%"></div>
                </div>
                <div style="font-size:10px;color:var(--hp-muted);margin-bottom:12px">
                    Máximo: {{ $producto->stock_maximo ? $producto->stock_maximo . ' unidades' : 'No definido' }}
                </div>

                <div class="pd-stat-grid">
                    <div class="pd-stat">
                        <div class="s-label">Última compra</div>
                        <div class="s-val">{{ $producto->ultima_compra ? $producto->ultima_compra->format('d/m/Y') : '—' }}</div>
                    </div>
                    <div class="pd-stat">
                        <div class="s-label">Última venta</div>
                        <div class="s-val">{{ $producto->ultima_venta ? $producto->ultima_venta->format('d/m/Y') : '—' }}</div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- ── Columna principal ── --}}
    <div>

        {{-- Info general --}}
        <div class="pd-card">
            <div class="pd-card-title"><i class="fas fa-info-circle"></i> Información general</div>
            <div class="pd-card-body">

                <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:14px">
                    <div>
                        <div style="font-size:20px;font-weight:600;color:var(--hp-ink);line-height:1.2">{{ $producto->nombre }}</div>
                        <div style="font-size:12px;color:var(--hp-muted);margin-top:3px">
                            {{ $producto->codigo_barras ? 'Cód. barras: ' . $producto->codigo_barras : 'Sin código de barras' }}
                        </div>
                    </div>
                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                        @if($producto->categoria)
                            <span class="pd-badge blue"><i class="fas fa-tag"></i> {{ $producto->categoria->nombre }}</span>
                        @endif
                        @if($producto->stock == 0)
                            <span class="pd-badge red"><i class="fas fa-times-circle"></i> Agotado</span>
                        @elseif($producto->stock < 5)
                            <span class="pd-badge amber"><i class="fas fa-exclamation-triangle"></i> Stock bajo</span>
                        @else
                            <span class="pd-badge green"><i class="fas fa-check-circle"></i> Disponible</span>
                        @endif
                    </div>
                </div>

                @if($producto->descripcion)
                    <div style="font-size:13px;color:var(--hp-muted);background:var(--hp-surface-2);border-radius:7px;padding:10px 12px;margin-bottom:14px;line-height:1.6">
                        {{ $producto->descripcion }}
                    </div>
                @endif

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">

                    {{-- Precios --}}
                    <div style="background:var(--hp-surface-2);border-radius:8px;padding:12px 14px">
                        <div style="font-size:10px;font-weight:600;color:var(--hp-muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:10px">Precios</div>
                        <div class="pd-price-row">
                            <span class="pd-price-label">Precio de venta</span>
                            <span class="pd-price-val green">S/ {{ number_format($producto->precio, 2) }}</span>
                        </div>
                        <div class="pd-price-row">
                            <span class="pd-price-label">Precio de compra</span>
                            <span class="pd-price-val">S/ {{ number_format($producto->precio_compra ?? 0, 2) }}</span>
                        </div>
                        <div class="pd-price-row">
                            <span class="pd-price-label">Margen</span>
                            <span class="pd-price-val">
                                @if($producto->precio_compra)
                                    {{ number_format((($producto->precio - $producto->precio_compra) / $producto->precio_compra) * 100, 1) }}%
                                @else
                                    —
                                @endif
                            </span>
                        </div>
                    </div>

                    {{-- Datos --}}
                    <div style="background:var(--hp-surface-2);border-radius:8px;padding:12px 14px">
                        <div style="font-size:10px;font-weight:600;color:var(--hp-muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:10px">Datos</div>
                        <div class="pd-info-row">
                            <span class="pd-info-label">Registrado</span>
                            <span class="pd-info-val">{{ $producto->created_at->format('d/m/Y') }}</span>
                        </div>
                        <div class="pd-info-row">
                            <span class="pd-info-label">Stock actual</span>
                            <span class="pd-info-val">{{ $producto->stock }} uds.</span>
                        </div>
                        <div class="pd-info-row">
                            <span class="pd-info-label">Stock máximo</span>
                            <span class="pd-info-val">{{ $producto->stock_maximo ?? '—' }}</span>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        {{-- Kardex reciente --}}
        <div class="pd-card">
            <div class="pd-card-title" style="justify-content:space-between">
                <span style="display:flex;align-items:center;gap:5px"><i class="fas fa-history"></i> Kardex reciente</span>
                <a href="{{ route('inventario.kardex', ['producto_id' => $producto->id]) }}"
                   style="font-size:11px;color:#22c55e;text-decoration:none;font-weight:500">
                    Ver completo <i class="fas fa-arrow-right" style="font-size:10px"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="pd-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Movimiento</th>
                            <th>Cantidad</th>
                            <th>Responsable</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($movimientosRecientes as $mov)
                            <tr>
                                <td style="color:var(--hp-muted)">{{ $mov->created_at->format('d/m/Y h:i A') }}</td>
                                <td>{{ $mov->tipo_legible }}</td>
                                <td>
                                    <span class="pd-badge {{ $mov->cantidad > 0 ? 'green' : ($mov->cantidad < 0 ? 'red' : 'gray') }}">
                                        {{ $mov->cantidad > 0 ? '+' : '' }}{{ $mov->cantidad }}
                                    </span>
                                </td>
                                <td style="color:var(--hp-muted)">{{ $mov->responsable->name ?? 'Sistema' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align:center;padding:2rem;color:var(--hp-muted);font-size:13px">
                                    Todavía no hay movimientos registrados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

{{-- QR Modal --}}
<div class="pd-modal-overlay" id="qrOverlay" onclick="closeQr(event)">
    <div class="pd-modal">
        <div class="pd-modal-header">
            <span class="pd-modal-title"><i class="fas fa-qrcode" style="color:#22c55e;margin-right:6px"></i> Código QR del producto</span>
            <button class="pd-modal-close" onclick="closeQrDirect()">&times;</button>
        </div>
        <div class="pd-modal-body">
            <div id="qrcode" style="display:inline-block;padding:12px;border:0.5px solid var(--hp-border);border-radius:8px"></div>
            <p style="font-size:11px;color:var(--hp-muted);margin-top:10px;margin-bottom:0">
                Escanea para acceder rápidamente a la ficha del producto.
            </p>
        </div>
        <div class="pd-modal-footer">
            <button class="btn-pd-close" onclick="closeQrDirect()">Cerrar</button>
            <button class="btn-pd-dl" onclick="downloadQR()">
                <i class="fas fa-download"></i> Descargar
            </button>
        </div>
    </div>
</div>
@stop

@section('js')
<script src="https://cdn.rawgit.com/davidshimjs/qrcodejs/gh-pages/qrcode.min.js"></script>
<script>
var qrGenerated = false;

function openQr() {
    document.getElementById('qrOverlay').classList.add('open');
    if (!qrGenerated) {
        new QRCode(document.getElementById('qrcode'), {
            text: "{{ route('productos.show', $producto->id) }}",
            width: 200, height: 200,
            colorDark: '#000', colorLight: '#fff',
            correctLevel: QRCode.CorrectLevel.H
        });
        qrGenerated = true;
    }
}

function closeQrDirect() {
    document.getElementById('qrOverlay').classList.remove('open');
}

function closeQr(e) {
    if (e.target === document.getElementById('qrOverlay')) closeQrDirect();
}

function downloadQR() {
    var canvas = document.querySelector('#qrcode canvas');
    if (!canvas) return;
    var link = document.createElement('a');
    link.download = 'QR-{{ Str::slug($producto->nombre) }}.png';
    link.href = canvas.toDataURL('image/png');
    link.click();
}
</script>
@stop
