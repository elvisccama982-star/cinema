<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\CompanySetting;
use App\Models\PromotionCode;
use App\Support\ClientLoyaltyService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;

class ClientePortalController extends Controller
{
    private const INTENTOS_POR_DNI = 5;

    private const BLOQUEO_SEGUNDOS = 900;

    public function index()
    {
        return $this->pantalla();
    }

    /**
     * Los datos se muestran solo con DNI y fecha de nacimiento, y el aviso de error es el mismo
     * si el DNI existe o no: así nadie puede consultar a otra persona ni saber si es cliente.
     */
    public function consultar(Request $request)
    {
        $dni = preg_replace('/\D+/', '', (string) $request->input('dni'));
        $fecha = (string) $request->input('fecha_nacimiento');

        if (strlen($dni) !== 8 || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            return $this->pantalla($dni, 'Ingresa tu DNI de 8 dígitos y tu fecha de nacimiento.');
        }

        $clave = 'portal-cliente:' . $dni;

        if (RateLimiter::tooManyAttempts($clave, self::INTENTOS_POR_DNI)) {
            $minutos = (int) ceil(RateLimiter::availableIn($clave) / 60);

            return $this->pantalla($dni, 'Demasiados intentos con este DNI. Vuelve a probar en ' . $minutos . ($minutos === 1 ? ' minuto.' : ' minutos.'));
        }

        $cliente = Cliente::query()
            ->withMax('alquileres as ultima_visita_at', 'created_at')
            ->where('dni', $dni)
            ->whereDate('fecha_nacimiento', $fecha)
            ->first();

        if (! $cliente) {
            RateLimiter::hit($clave, self::BLOQUEO_SEGUNDOS);

            return $this->pantalla($dni, 'No pudimos verificar tus datos. Revísalos o pide ayuda en recepción.');
        }

        RateLimiter::clear($clave);

        return $this->pantalla($dni, null, $cliente);
    }

    private function pantalla(string $dni = '', ?string $searchError = null, ?Cliente $cliente = null)
    {
        $promociones = $cliente ? $this->availablePromotionsForClient($cliente) : collect();

        return response()
            ->view('portal.cliente', [
                'searched' => $dni !== '',
                'dni' => $dni,
                'searchError' => $searchError,
                'cliente' => $cliente,
                'company' => CompanySetting::current(),
                'loyaltyStatus' => $cliente ? ClientLoyaltyService::status($cliente) : ClientLoyaltyService::emptyStatus(),
                'promociones' => $promociones,
                'generalPromociones' => $promociones->where('is_personal', false)->values(),
                'personalPromociones' => $promociones->where('is_personal', true)->values(),
            ])
            // Que el navegador no guarde datos personales: el equipo puede ser compartido
            ->header('Cache-Control', 'no-store, private');
    }

    private function availablePromotionsForClient(Cliente $cliente): Collection
    {
        $now = now('America/Lima');

        return PromotionCode::query()
            ->withCount('redemptions')
            ->where('active', true)
            ->where(function ($query) use ($now) {
                $query
                    ->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($query) use ($now) {
                $query
                    ->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $now);
            })
            ->where(function ($query) use ($cliente) {
                $query
                    ->where(function ($inner) {
                        $inner->whereNull('target_cliente_id')->whereNull('target_dni');
                    })
                    ->orWhere('target_cliente_id', $cliente->id)
                    ->orWhere('target_dni', $cliente->dni);
            })
            ->orderByRaw("
                CASE
                    WHEN target_cliente_id IS NOT NULL OR target_dni IS NOT NULL THEN 0
                    ELSE 1
                END
            ")
            ->orderByDesc('ends_at')
            ->get()
            ->filter(function (PromotionCode $promotion) {
                if ($promotion->usage_limit !== null && $promotion->redemptions_count >= $promotion->usage_limit) {
                    return false;
                }

                return true;
            })
            ->take(8)
            ->values()
            ->map(function (PromotionCode $promotion) {
                return [
                    'code' => $promotion->code,
                    'name' => $promotion->name,
                    'description' => $promotion->description,
                    'discount_label' => $promotion->discount_type === 'fixed'
                        ? 'S/ ' . number_format((float) $promotion->discount_value, 2)
                        : number_format((float) $promotion->discount_value, 0) . '%',
                    'applies_to' => $promotion->applies_to,
                    'ends_at' => $promotion->ends_at ? Carbon::parse($promotion->ends_at)->format('d/m/Y') : null,
                    'usage_limit' => $promotion->usage_limit,
                    'remaining' => $promotion->usage_limit !== null
                        ? max(0, (int) $promotion->usage_limit - (int) $promotion->redemptions_count)
                        : null,
                    'is_personal' => filled($promotion->target_cliente_id) || filled($promotion->target_dni),
                ];
            });
    }
}
