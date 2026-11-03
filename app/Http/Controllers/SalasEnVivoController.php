<?php

namespace App\Http\Controllers;

use App\Support\CajaGuard;
use App\Support\SalasEnVivo;

class SalasEnVivoController extends Controller
{
    public function index()
    {
        $this->requireAnyPermission(['services.view']);

        return view('salas.en-vivo', $this->datos());
    }

    /** Solo las tarjetas: la pantalla las pide cada cierto tiempo sin recargarse. */
    public function tarjetas()
    {
        $this->requireAnyPermission(['services.view']);

        return view('salas.partials.en-vivo-tarjetas', $this->datos());
    }

    private function datos(): array
    {
        return SalasEnVivo::tablero() + [
            'fases' => SalasEnVivo::FASES,
            'cajaActiva' => (bool) CajaGuard::cajaAbierta(),
            'esSuperAdmin' => (bool) auth()->user()?->hasRole('super-admin'),
        ];
    }
}
