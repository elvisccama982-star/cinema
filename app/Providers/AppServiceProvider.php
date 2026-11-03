<?php

namespace App\Providers;

use App\Http\Controllers\SupervisionController;
use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\PromotionCode;
use App\Models\User;
use App\Support\SidebarMenuBuilder;
use App\Support\TopNotificationCenter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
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
        // El super-admin puede actuar sobre cualquier permiso; los controles de caja se validan aparte.
        Gate::before(function ($user, $ability) {
            return $user->hasRole('super-admin') ? true : null;
        });

        $databaseAvailable = $this->databaseAvailable();

        $lowStockCount = $databaseAvailable && Schema::hasTable('productos')
            ? Cache::remember('productos_stock_bajo_count', 60, fn () => Producto::where('stock', '<', 5)->count())
            : 0;

        $cajaAbiertaGlobal = $databaseAvailable && Schema::hasTable('cajas')
            ? Caja::with('usuarioApertura')->abierta()->latest('fecha_apertura')->first()
            : null;

        $birthdayTodayCount = $databaseAvailable
            && Schema::hasTable('clientes')
            && Schema::hasColumn('clientes', 'fecha_nacimiento')
            ? Cliente::whereMonth('fecha_nacimiento', now('America/Lima')->month)
                ->whereDay('fecha_nacimiento', now('America/Lima')->day)
                ->count()
            : 0;

        $blockedUsersCount = $databaseAvailable && Schema::hasTable('users') && Schema::hasColumn('users', 'locked_at')
            ? User::whereNotNull('locked_at')->count()
            : 0;

        $promotionExpiringCount = $databaseAvailable && Schema::hasTable('promotion_codes')
            ? PromotionCode::where('active', true)
                ->whereNotNull('ends_at')
                ->whereBetween('ends_at', [now('America/Lima'), now('America/Lima')->copy()->addDays(5)])
                ->count()
            : 0;

        // Solo lo que muestra la pantalla de alertas: cumpleaños, bloqueos y promociones tienen su propio aviso
        $expiryAlertCount = $databaseAvailable && Schema::hasTable('productos')
            ? Cache::remember('productos_vencimiento_alerta_count', 60, fn () => Producto::whereNotNull('fecha_vencimiento')
                ->whereDate('fecha_vencimiento', '<=', now('America/Lima')->addDays(SupervisionController::EXPIRY_SOON_DAYS)->toDateString())
                ->count())
            : 0;

        $menuAlertCount = $lowStockCount
            + $expiryAlertCount
            + ($databaseAvailable && Schema::hasTable('cajas')
                ? Caja::abierta()->where('fecha_apertura', '<=', now('America/Lima')->subHours(SupervisionController::CASH_OPEN_HOURS_THRESHOLD)->toDateTimeString())->count()
                : 0);

        config([
            'cinema.menu' => SidebarMenuBuilder::build([
                'low_stock_count' => $lowStockCount,
                'birthday_today_count' => $birthdayTodayCount,
                'blocked_users_count' => $blockedUsersCount,
                'promotion_expiring_count' => $promotionExpiringCount,
                'alert_count' => $menuAlertCount,
                'caja_abierta' => (bool) ($databaseAvailable && Schema::hasTable('cajas') && auth()->check()
                    ? Caja::abiertaParaUsuario(auth()->id())->exists()
                    : false),
            ]),
        ]);

        // Compartir productos con stock bajo en todas las vistas
        View::composer('*', function ($view) use ($databaseAvailable) {
            if (! $databaseAvailable) {
                $view->with('productosStockBajo', collect())
                    ->with('lowStockCount', 0)
                    ->with('cajaAbiertaGlobal', null)
                    ->with('cajaAbiertaUsuario', null)
                    ->with('birthdayTodayCount', 0)
                    ->with('appNotifications', [])
                    ->with('appNotificationsCount', 0);

                return;
            }

            // Definir el umbral de stock bajo (por ejemplo 5 unidades)
            $umbral = 5;

            // Usar caché para evitar consultas repetidas
            $productosStockBajo = Cache::remember('productos_stock_bajo', 60, function () use ($umbral) {
                return Producto::where('stock', '<', $umbral)->get();
            });

            // Contar cuántos productos tienen stock bajo
            $lowStockCount = $productosStockBajo->count();

            $cajaAbiertaGlobal = Schema::hasTable('cajas')
                ? Caja::with('usuarioApertura')
                    ->abierta()
                    ->latest('fecha_apertura')
                    ->first()
                : null;

            $cajaAbiertaUsuario = Schema::hasTable('cajas') && auth()->check()
                ? Caja::with('usuarioApertura')
                    ->abiertaParaUsuario(auth()->id())
                    ->latest('fecha_apertura')
                    ->first()
                : null;

            $birthdayTodayCount = Schema::hasTable('clientes')
                && Schema::hasColumn('clientes', 'fecha_nacimiento')
                ? Cliente::whereMonth('fecha_nacimiento', now('America/Lima')->month)
                    ->whereDay('fecha_nacimiento', now('America/Lima')->day)
                    ->count()
                : 0;

            $notificationPayload = TopNotificationCenter::build(auth()->user());

            // Pasar las variables a todas las vistas
            $view->with('productosStockBajo', $productosStockBajo)
                 ->with('lowStockCount', $lowStockCount)
                 ->with('cajaAbiertaGlobal', $cajaAbiertaGlobal)
                 ->with('cajaAbiertaUsuario', $cajaAbiertaUsuario)
                 ->with('birthdayTodayCount', $birthdayTodayCount)
                 ->with('appNotifications', $notificationPayload['items'])
                 ->with('appNotificationsCount', $notificationPayload['count']);
        });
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
