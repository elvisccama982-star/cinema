<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\CompanySetting;
use App\Models\PromotionCode;
use App\Support\ClientLoyaltyService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ClientePortalController extends Controller
{
    public function index()
    {
        return $this->pantalla();
    }

    /**
     * Con solo el DNI cualquiera puede consultar, así que se muestra lo mínimo:
     * nombre abreviado y visitas, sin fechas ni el DNI en la dirección de la página.
     */
    public function consultar(Request $request)
    {
        $dni = preg_replace('/\D+/', '', (string) $request->input('dni'));

        if (strlen($dni) !== 8) {
            return $this->pantalla($dni, 'Escribe tu DNI de 8 dígitos.');
        }

        $cliente = Cliente::where('dni', $dni)->first();

        if (! $cliente) {
            return $this->pantalla($dni, 'No encontramos ese DNI. Revisa el número o regístrate en recepción.');
        }

        return $this->pantalla($dni, null, $cliente);
    }

    private function pantalla(string $dni = '', ?string $searchError = null, ?Cliente $cliente = null)
    {
        return response()
            ->view('portal.cliente', [
                'dni' => $dni,
                'searchError' => $searchError,
                'cliente' => $cliente,
                'nombreCorto' => $cliente ? $this->nombreCorto($cliente) : null,
                'company' => CompanySetting::current(),
                'loyaltyStatus' => $cliente ? ClientLoyaltyService::status($cliente) : ClientLoyaltyService::emptyStatus(),
                'promociones' => $cliente ? $this->availablePromotionsForClient($cliente) : collect(),
            ])
            // Que el navegador no guarde datos personales: el equipo puede ser compartido
            ->header('Cache-Control', 'no-store, private');
    }

    /** "ANA MARIA QUISPE" pasa a "Ana M.": basta para reconocerse sin mostrar el nombre completo. */
    private function nombreCorto(Cliente $cliente): string
    {
        $partes = preg_split('/\s+/', trim((string) ($cliente->nombre_completo ?: $cliente->nombre))) ?: [];
        $nombre = mb_convert_case((string) ($partes[0] ?? ''), MB_CASE_TITLE, 'UTF-8');
        $inicial = isset($partes[1]) ? ' ' . mb_strtoupper(mb_substr($partes[1], 0, 1)) . '.' : '';

        return trim($nombre . $inicial) ?: 'cliente';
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
                    // Con solo el DNI cualquiera entra aquí: el código personal no se muestra
                    'code' => filled($promotion->target_cliente_id) || filled($promotion->target_dni) ? null : $promotion->code,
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
