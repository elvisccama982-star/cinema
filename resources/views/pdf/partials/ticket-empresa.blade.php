@php $empresa = \App\Models\CompanySetting::current(); @endphp
<div class="ticket-empresa" style="text-align: center;">
    <div style="font-size: 16px; font-weight: bold; letter-spacing: 1px;">{{ mb_strtoupper($empresa->display_name) }}</div>
    @if ($empresa->ruc)
        <div>RUC: {{ $empresa->ruc }}</div>
    @endif
    @if ($empresa->address)
        <div>{{ $empresa->address }}</div>
    @endif
    @if ($empresa->phone)
        <div>Tel: {{ $empresa->phone }}</div>
    @endif
</div>
