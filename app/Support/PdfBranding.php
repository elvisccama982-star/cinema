<?php

namespace App\Support;

use App\Models\CompanySetting;

class PdfBranding
{
    public static function report(string $title, string $subtitle, array $stats = []): array
    {
        $company = CompanySetting::current();

        return [
            'company' => $company,
            'title' => $title,
            'subtitle' => $subtitle,
            'stats' => $stats,
            'generated_at' => now('America/Lima'),
            'generated_by' => auth()->user()->name ?? 'Sistema',
            'primary_color' => $company->primary_color ?: '#16a34a',
        ];
    }
}
