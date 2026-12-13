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

// Último recurso si nadie puede entrar para quitarlo desde Usuarios
Artisan::command('usuario:quitar-dos-pasos {usuario}', function (string $usuario) {
    $user = \App\Models\User::where('username', $usuario)->orWhere('email', $usuario)->first();

    if (! $user) {
        $this->error('No existe ese usuario.');

        return 1;
    }

    $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null])->save();
    \App\Support\AuditLogger::log('auth.two_factor.removed', $user, ['user_id' => $user->id, 'origen' => 'consola'], 'Se quitó Google Authenticator desde la consola.');
    $this->info('Google Authenticator quitado de ' . $user->username . '.');

    return 0;
})->purpose('Quita Google Authenticator de una cuenta');

Schedule::command('respaldo:crear')->dailyAt('23:30');
