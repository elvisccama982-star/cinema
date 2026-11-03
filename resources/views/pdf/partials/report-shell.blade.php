<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $branding['title'] ?? 'Reporte' }}</title>
    <style>
        @page { margin: 28px 34px 74px; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            color: #1f2937;
            font-size: 11px;
            margin: 0;
        }
        .pdf-header {
            width: 100%;
            border-bottom: 2px solid {{ $branding['primary_color'] ?? '#16a34a' }};
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .pdf-header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .pdf-header-table td {
            vertical-align: top;
        }
        .pdf-logo {
            display: block;
            margin-bottom: 6px;
        }
        .pdf-brand-name {
            font-size: 20px;
            font-weight: 800;
            color: {{ $branding['primary_color'] ?? '#16a34a' }};
            margin-bottom: 4px;
        }
        .pdf-brand-meta {
            font-size: 9px;
            color: #6b7280;
            line-height: 1.45;
        }
        .pdf-title {
            font-size: 21px;
            font-weight: 800;
            text-transform: uppercase;
            color: #0f172a;
            text-align: right;
            margin: 0 0 4px;
        }
        .pdf-subtitle {
            font-size: 10px;
            color: #64748b;
            text-align: right;
        }
        .pdf-stats {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin-bottom: 18px;
        }
        .pdf-stat {
            border: 1px solid #dce5de;
            border-left: 5px solid {{ $branding['primary_color'] ?? '#16a34a' }};
            border-radius: 10px;
            padding: 10px 12px;
            background: #f8fbf9;
        }
        .pdf-stat-label {
            display: block;
            font-size: 9px;
            color: #64748b;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .pdf-stat-value {
            font-size: 11px;
            font-weight: 700;
            color: #0f172a;
        }
        .pdf-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        .pdf-table th,
        .pdf-table td {
            border: 1px solid #e5e7eb;
            padding: 8px 10px;
            vertical-align: top;
        }
        .pdf-table th {
            background: {{ $branding['primary_color'] ?? '#16a34a' }};
            color: #fff;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        .pdf-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }
        .pdf-footer {
            position: fixed;
            bottom: -54px;
            left: 0;
            right: 0;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
            font-size: 8.5px;
            color: #6b7280;
        }
        .pdf-footer-table {
            width: 100%;
            border-collapse: collapse;
        }
        .pdf-footer-note {
            line-height: 1.4;
        }
        .pdf-footer-page {
            text-align: right;
        }
        .pdf-footer-page::before {
            content: "Página " counter(page) " de " counter(pages);
        }
        .pdf-section-title {
            font-size: 13px;
            font-weight: 800;
            color: #0f172a;
            margin: 16px 0 8px;
        }
    </style>
</head>
<body>
    <div class="pdf-header">
        <table class="pdf-header-table">
            <tr>
                <td width="52%">
                    @if (($branding['company']->logo_absolute_path ?? null))
                        <img src="{{ $branding['company']->logo_absolute_path }}" alt="Logo" class="pdf-logo" style="{{ $branding['company']->pdf_logo_style }}">
                    @endif
                    <div class="pdf-brand-name">{{ $branding['company']->display_name ?? config('app.name') }}</div>
                    <div class="pdf-brand-meta">
                        @if ($branding['company']->company_name)
                            {{ $branding['company']->company_name }}<br>
                        @endif
                        @if ($branding['company']->ruc)
                            RUC: {{ $branding['company']->ruc }}<br>
                        @endif
                        @if ($branding['company']->address)
                            {{ $branding['company']->address }}<br>
                        @endif
                        @if ($branding['company']->phone)
                            Tel: {{ $branding['company']->phone }}
                        @endif
                        @if ($branding['company']->email)
                            @if ($branding['company']->phone) | @endif{{ $branding['company']->email }}
                        @endif
                        @if ($branding['company']->website)
                            <br>{{ $branding['company']->website }}
                        @endif
                    </div>
                </td>
                <td width="48%">
                    <div class="pdf-title">{{ $branding['title'] ?? 'Reporte' }}</div>
                    <div class="pdf-subtitle">{{ $branding['subtitle'] ?? '' }}</div>
                </td>
            </tr>
        </table>
    </div>

    @if (! empty($branding['stats'] ?? []))
        <table class="pdf-stats">
            <tr>
                @foreach (($branding['stats'] ?? []) as $stat)
                    <td class="pdf-stat">
                        <span class="pdf-stat-label">{{ $stat['label'] ?? '' }}</span>
                        <span class="pdf-stat-value">{{ $stat['value'] ?? '' }}</span>
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    {{ $slot }}

    <div class="pdf-footer">
        <table class="pdf-footer-table">
            <tr>
                <td class="pdf-footer-note">
                    {{ $branding['company']->footer_note ?: 'Documento generado automáticamente por el sistema.' }}
                </td>
                <td class="pdf-footer-page"></td>
            </tr>
        </table>
    </div>
</body>
</html>
