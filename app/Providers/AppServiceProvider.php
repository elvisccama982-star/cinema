<?php

namespace App\Providers;

use App\Http\Controllers\SupervisionController;
use App\Models\Caja;
use App\Models\CompanySetting;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\PromotionCode;
use App\Models\User;
use App\Support\SidebarMenuBuilder;
use App\Support\TopNotificationCenter;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    
    /**
     * Registra cualquier servicio de la aplicación.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap cualquier servicio de la aplicación.
     *
     * @return void
     */
    public function boot()
    {
        // El enlace del correo usa siempre APP_URL, nunca el dominio que mande quien hace la petición
        $enlaceClave = fn ($user, string $token) => rtrim((string) config('app.url'), '/')
            . route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false);
        ResetPassword::createUrlUsing($enlaceClave);
        ResetPassword::toMailUsing(function ($user, string $token) use ($enlaceClave) {
            $url = $enlaceClave($user, $token);
            $datos = [
                'url' => $url,
                'nombre' => $user->name,
                'minutos' => (int) config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60),
            ];

            return (new MailMessage())
                ->from(config('mail.from.address'), CompanySetting::current()->display_name)
                ->subject('Restablece tu clave de ' . CompanySetting::current()->display_name)
                ->action('Crear una clave nueva', $url)
                ->view(['html' => 'emails.restablecer-clave', 'text' => 'emails.texto.restablecer-clave'], $datos);
        });

        // Con nombre propio para que estos intentos no se sumen a los de otras pantallas
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(30)->by($request->ip())->response(
            fn () => back()->withErrors(['username' => 'Demasiados intentos desde esta conexión. Espera un minuto.'])->onlyInput('username')
        ));
        RateLimiter::for('recuperar-clave', fn (Request $request) => Limit::perMinute(6)->by($request->ip())->response(
            fn () => back()->withErrors(['email' => 'Demasiados intentos desde esta conexión. Espera un minuto.'])->onlyInput('email')
        ));

        // El super-admin puede actuar sobre cualquier permiso; los controles de caja se validan aparte.
        Gate::before(function ($user, $ability) {
            return $user->hasRole('super-admin') ? true : null;
        });

        $databaseAvailable = $this->databaseAvailable();

        // Al dibujar la pantalla ya existe la sesión; en boot() auth() siempre estaba vacío
        // y el menú decía "Caja cerrada" aunque la caja de esa persona estuviera abierta.
        View::composer('layouts.admin', fn () => $this->construirMenu($databaseAvailable));

        View::composer(['layouts.partials.hp-notificaciones', 'layouts.navigation'], function ($view) use ($databaseAvailable) {
            $aviso = $databaseAvailable
                ? TopNotificationCenter::build(auth()->user())
                : ['items' => collect(), 'count' => 0, 'urgente' => false];

            $view->with('appNotifications', $aviso['items'])
                ->with('appNotificationsCount', $aviso['count'])
                ->with('appNotificationsUrgente', $aviso['urgente']);
        });

    }

    private function construirMenu(bool $databaseAvailable): void
    {
        $conteos = ['low_stock_count' => 0, 'birthday_today_count' => 0, 'blocked_users_count' => 0, 'promotion_expiring_count' => 0, 'alert_count' => 0, 'caja_abierta' => false];

        // Sin revisar la estructura de la base en cada página: si falta una tabla (instalación nueva), el menú sale sin contadores
        if ($databaseAvailable) {
            try {
                $ahora = now('America/Lima');
                $lowStockCount = Cache::remember('productos_stock_bajo_count', 60, fn () => Producto::where('stock', '<', 5)->count());
                $expiryAlertCount = Cache::remember('productos_vencimiento_alerta_count', 60, fn () => Producto::whereNotNull('fecha_vencimiento')
                    ->whereDate('fecha_vencimiento', '<=', $ahora->copy()->addDays(SupervisionController::EXPIRY_SOON_DAYS)->toDateString())
                    ->count());
                $cajasExtendidas = Caja::abierta()->where('fecha_apertura', '<=', $ahora->copy()->subHours(SupervisionController::CASH_OPEN_HOURS_THRESHOLD)->toDateTimeString())->count();

                $conteos = [
                    'low_stock_count' => $lowStockCount,
                    'birthday_today_count' => Cliente::whereMonth('fecha_nacimiento', $ahora->month)->whereDay('fecha_nacimiento', $ahora->day)->count(),
                    'blocked_users_count' => User::bloqueados()->count(),
                    'promotion_expiring_count' => PromotionCode::where('active', true)
                        ->whereNotNull('ends_at')
                        ->whereBetween('ends_at', [$ahora, $ahora->copy()->addDays(5)])
                        ->count(),
                    // Solo lo que muestra la pantalla de alertas: cumpleaños, bloqueos y promociones tienen su propio aviso
                    'alert_count' => $lowStockCount + $expiryAlertCount + $cajasExtendidas,
                    'caja_abierta' => auth()->check() && Caja::abiertaParaUsuario(auth()->id())->exists(),
                ];
            } catch (QueryException $exception) {
                report($exception);
            }
        }

        config(['cinema.menu' => SidebarMenuBuilder::build($conteos)]);
    }

    private function databaseAvailable(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (\Throwable $exception) {
            return false;
        }
    }
}
