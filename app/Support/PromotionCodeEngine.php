<?php

namespace App\Support;

use App\Models\Cliente;
use App\Models\PromotionCode;
use App\Models\PromotionRedemption;

class PromotionCodeEngine
{
    public static function preview(
        string $rawCode,
        string $appliesTo,
        float $amount,
        ?Cliente $cliente = null,
        ?string $dni = null
    ): array {
        $code = strtoupper(trim($rawCode));
        $promotion = PromotionCode::withCount('redemptions')
            ->whereRaw('UPPER(code) = ?', [$code])
            ->first();

        if (! $promotion) {
            throw new \DomainException('El código promocional no existe.');
        }

        if (! $promotion->active) {
            throw new \DomainException('Este código promocional está inactivo.');
        }

        if (! in_array($promotion->applies_to, ['both', $appliesTo], true)) {
            throw new \DomainException('Este código no aplica para esta operación.');
        }

        $now = now('America/Lima');
        if ($promotion->starts_at && $promotion->starts_at->gt($now)) {
            throw new \DomainException('Este código aún no está vigente.');
        }

        if ($promotion->ends_at && $promotion->ends_at->lt($now)) {
            throw new \DomainException('Este código ya venció.');
        }

        if ($promotion->usage_limit !== null && $promotion->redemptions_count >= $promotion->usage_limit) {
            throw new \DomainException('Este código ya alcanzó su límite de usos.');
        }

        if ($promotion->min_amount !== null && $amount < (float) $promotion->min_amount) {
            throw new \DomainException('El monto mínimo para usar este código es S/ ' . number_format((float) $promotion->min_amount, 2) . '.');
        }

        $normalizedDni = filled($dni) ? preg_replace('/\D+/', '', (string) $dni) : null;
        if ($promotion->target_cliente_id && (! $cliente || (int) $cliente->id !== (int) $promotion->target_cliente_id)) {
            throw new \DomainException('Este código fue asignado a otro cliente.');
        }

        if ($promotion->target_dni && $normalizedDni !== trim((string) $promotion->target_dni)) {
            throw new \DomainException('Este código solo es válido para el DNI asignado por administración.');
        }

        $discount = self::calculateDiscount($promotion, $amount);
        if ($discount <= 0) {
            throw new \DomainException('El código no generó descuento para este monto.');
        }

        $finalAmount = max(0, round($amount - $discount, 2));

        return [
            'promotion' => $promotion,
            'original_amount' => round($amount, 2),
            'discount_amount' => round($discount, 2),
            'final_amount' => $finalAmount,
        ];
    }

    public static function consume(PromotionCode $promotion, array $payload): PromotionRedemption
    {
        return PromotionRedemption::create([
            'promotion_code_id' => $promotion->id,
            'cliente_id' => $payload['cliente_id'] ?? null,
            'alquiler_id' => $payload['alquiler_id'] ?? null,
            'venta_id' => $payload['venta_id'] ?? null,
            'used_by' => $payload['used_by'] ?? auth()->id(),
            'customer_name' => $payload['customer_name'] ?? null,
            'customer_dni' => $payload['customer_dni'] ?? null,
            'applies_to' => $payload['applies_to'],
            'original_amount' => $payload['original_amount'],
            'discount_amount' => $payload['discount_amount'],
            'final_amount' => $payload['final_amount'],
            'used_at' => now('America/Lima'),
        ]);
    }

    private static function calculateDiscount(PromotionCode $promotion, float $amount): float
    {
        $discount = $promotion->discount_type === 'fixed'
            ? (float) $promotion->discount_value
            : ($amount * ((float) $promotion->discount_value / 100));

        if ($promotion->max_discount !== null) {
            $discount = min($discount, (float) $promotion->max_discount);
        }

        return min(round($discount, 2), round($amount, 2));
    }
}
