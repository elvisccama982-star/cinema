<?php

namespace App\Support;

use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\PromotionCode;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class TopNotificationCenter
{
    public static function build($user): array
    {
        if (! $user) {
            return [
                'items' => collect(),
                'count' => 0,
            ];
        }

        $items = collect();
        $count = 0;
        $timezone = 'America/Lima';
        $now = now($timezone);

        if (Schema::hasTable('productos') && $user->canAny(['products.view', 'supervision.view'])) {
            $stockBajo = Producto::where('stock', '<', 5)->count();

            if ($stockBajo > 0) {
                $items->push([
                    'title' => 'Stock bajo',
                    'message' => $stockBajo . ' producto(s) necesitan reposicion.',
                    'icon' => 'fas fa-box-open',
                    'tone' => 'warning',
                    'url' => route('supervision.alertas'),
                    'count' => $stockBajo,
                ]);

                $count += $stockBajo;
            }
        }

        if (Schema::hasTable('clientes')
            && Schema::hasColumn('clientes', 'fecha_nacimiento')
            && $user->can('clients.view')) {
            $cumplesHoy = Cliente::whereMonth('fecha_nacimiento', $now->month)
                ->whereDay('fecha_nacimiento', $now->day)
                ->count();

            if ($cumplesHoy > 0) {
                $items->push([
                    'title' => 'Cumpleaños del día',
                    'message' => $cumplesHoy . ' cliente(s) cumplen hoy.',
                    'icon' => 'fas fa-birthday-cake',
                    'tone' => 'info',
                    'url' => route('clientes.index', ['cumple' => 'hoy']),
                    'count' => $cumplesHoy,
                ]);

                $count += $cumplesHoy;
            }
        }

        if (Schema::hasTable('promotion_codes') && $user->canAny(['promotions.view', 'promotions.apply'])) {
            $promosPorVencer = PromotionCode::query()
                ->where('active', true)
                ->whereNotNull('ends_at')
                ->whereBetween('ends_at', [$now, $now->copy()->addDays(5)])
                ->count();

            if ($promosPorVencer > 0) {
                $items->push([
                    'title' => 'Promociones por vencer',
                    'message' => $promosPorVencer . ' codigo(s) cierran en los próximos 5 días.',
                    'icon' => 'fas fa-ticket-alt',
                    'tone' => 'danger',
                    'url' => route('promotions.index'),
                    'count' => $promosPorVencer,
                ]);

                $count += $promosPorVencer;
            }
        }

        if (Schema::hasTable('users') && $user->can('users.view')) {
            $bloqueados = User::whereNotNull('locked_at')->count();

            if ($bloqueados > 0) {
                $items->push([
                    'title' => 'Usuarios bloqueados',
                    'message' => $bloqueados . ' cuenta(s) requieren desbloqueo.',
                    'icon' => 'fas fa-user-lock',
                    'tone' => 'secondary',
                    'url' => route('usuarios.index', ['security' => 'locked']),
                    'count' => $bloqueados,
                ]);

                $count += $bloqueados;
            }
        }

        if (Schema::hasTable('cajas') && $user->canAny(['cash.view', 'supervision.view'])) {
            $cajaAbierta = Caja::abierta()->latest('fecha_apertura')->first();

            if ($cajaAbierta && $now->diffInHours($cajaAbierta->fecha_apertura) >= 8) {
                $items->push([
                    'title' => 'Caja extendida',
                    'message' => 'Hay una caja abierta por demasiadas horas.',
                    'icon' => 'fas fa-cash-register',
                    'tone' => 'warning',
                    'url' => route('supervision.alertas'),
                    'count' => 1,
                ]);

                $count += 1;
            }
        }

        return [
            'items' => $items->take(6),
            'count' => $count,
        ];
    }
}
