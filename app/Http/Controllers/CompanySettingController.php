<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CompanySettingController extends Controller
{
    public function edit()
    {
        $this->requireAnyPermission(['users.edit']);

        return view('company-settings.edit', [
            'companySetting' => CompanySetting::current(),
        ]);
    }

    public function update(Request $request)
    {
        $this->requireAnyPermission(['users.edit']);

        $companySetting = CompanySetting::current();

        // Escribir "miempresa.com" es lo natural; sin esto la regla url lo rechazaría
        $website = trim((string) $request->input('website'));
        if ($website !== '' && ! preg_match('#^https?://#i', $website)) {
            $request->merge(['website' => 'https://' . $website]);
        }

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:160'],
            'trade_name' => ['nullable', 'string', 'max:160'],
            'ruc' => ['nullable', 'digits:11'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\s-]{6,20}$/'],
            'email' => ['nullable', 'email', 'max:160'],
            'website' => ['nullable', 'url', 'max:160'],
            'address' => ['nullable', 'string', 'max:255'],
            'footer_note' => ['nullable', 'string', 'max:500'],
            'primary_color' => ['nullable', 'string', 'max:20', 'regex:/^#?[0-9A-Fa-f]{6}$/'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
            'remove_logo' => ['nullable', 'boolean'],
        ], [
            'phone.regex' => 'El teléfono solo puede tener números, espacios y los signos + ( ) -.',
            'primary_color.regex' => 'Escribe el color como #16a34a.',
        ], [
            'company_name' => 'razón social',
            'trade_name' => 'nombre comercial',
            'ruc' => 'RUC',
            'phone' => 'teléfono',
            'email' => 'correo',
            'website' => 'sitio web',
            'address' => 'dirección',
            'footer_note' => 'nota al pie',
            'primary_color' => 'color principal',
        ]);

        $logoAnterior = $companySetting->logo_path;

        if ($request->boolean('remove_logo')) {
            $validated['logo_path'] = null;
        }

        if ($request->hasFile('logo')) {
            $validated['logo_path'] = $request->file('logo')->store('company', 'public');
        }

        if (filled($validated['primary_color'] ?? null)) {
            $validated['primary_color'] = '#' . strtolower(ltrim((string) $validated['primary_color'], '#'));
        }

        unset($validated['logo'], $validated['remove_logo']);

        $companySetting->fill($validated);
        $cambios = array_keys($companySetting->getDirty());
        $companySetting->save();
        $companySetting->clearCache();

        // El archivo anterior se borra solo cuando el nuevo dato ya quedó guardado
        if ($logoAnterior && in_array('logo_path', $cambios, true)) {
            Storage::disk('public')->delete($logoAnterior);
        }

        if ($cambios !== []) {
            AuditLogger::log(
                'company.updated',
                $companySetting,
                ['campos' => $cambios],
                'Actualizó los datos de la empresa.'
            );
        }

        return back()->with('success', 'Los datos de la empresa se guardaron correctamente.');
    }
}
