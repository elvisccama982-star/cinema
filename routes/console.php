<?php

use Illuminate\Foundation\Inspiring;
use App\Support\RespaldoBaseDatos;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('respaldo:crear', function () {
    try {
        $this->info('Respaldo creado: ' . RespaldoBaseDatos::crear());
    } catch (\RuntimeException $exception) {
        $this->error($exception->getMessage());

        return 1;
    }

    return 0;
})->purpose('Crea una copia completa de la base de datos');

Schedule::command('respaldo:crear')->dailyAt('23:30');
