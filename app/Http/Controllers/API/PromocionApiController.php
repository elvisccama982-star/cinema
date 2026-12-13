<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\PromotionCodeController;
use App\Models\PromotionCode;
use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Cupones para la app móvil, con las mismas reglas que la web. */
class PromocionApiController extends PromotionCodeController
{
    public function lista(Request $request): JsonResponse
    {
        $pagina = $this->consultaPromociones(
            trim((string) $request->input('search')),
            (string) $request->input('status', 'all'),
            (string) $request->input('applies_to', 'all'),
        )->paginate(min(50, max(5, $request->integer('por_pagina', 20))));

        $pagina->getCollection()->transform(fn (PromotionCode $p) => $this->datos($p));

        return response()->json(['success' => true, 'estadisticas' => $this->estadisticasPromociones(), 'data' => $pagina]);
    }

    public function mostrar(PromotionCode $promotion): JsonResponse
    {
        $promotion->load(['targetCliente:id,nombre_completo,nombre,dni', 'creator:id,name'])->loadCount('redemptions');

        return response()->json(['success' => true, 'data' => $this->datos($promotion)]);
    }

    public function guardar(Request $request): JsonResponse
    {
        $data = $this->validatePromotion($request);
        $promo = PromotionCode::create($this->datosPromocion($data, $request) + ['created_by' => auth()->id()]);

        AuditLogger::log('promotions.created', $promo, ['promotion_code_id' => $promo->id, 'code' => $promo->code], 'Creó un código promocional.');

        return response()->json(['success' => true, 'message' => 'Cupón creado correctamente.', 'data' => $this->datos($promo->loadCount('redemptions'))], 201);
    }

    public function actualizar(Request $request, PromotionCode $promotion): JsonResponse
    {
        $data = $this->validatePromotion($request, $promotion);
        $promotion->update($this->datosPromocion($data, $request));

        AuditLogger::log('promotions.updated', $promotion, ['promotion_code_id' => $promotion->id, 'code' => $promotion->code], 'Actualizó un código promocional.');

        return response()->json(['success' => true, 'message' => 'Cupón actualizado correctamente.', 'data' => $this->datos($promotion->loadCount('redemptions'))]);
    }

    public function eliminar(Request $request, PromotionCode $promotion): JsonResponse
    {
        $validated = $request->validate([
            'codigo_admin' => 'required|string',
            'observacion_seguridad' => 'required|string|min:8|max:255',
        ], [
            'codigo_admin.required' => 'Ingresa el código admin.',
            'observacion_seguridad.required' => 'Escribe el motivo.',
            'observacion_seguridad.min' => 'El motivo debe tener al menos 8 caracteres.',
        ]);

        if (! AdminCodeGuard::validate($validated['codigo_admin'])) {
            return response()->json(['success' => false, 'message' => AdminCodeGuard::errorMessage()], 422);
        }

        return response()->json(['success' => true, 'message' => $this->quitarPromocion($promotion, $validated['observacion_seguridad'])]);
    }

    private function datos(PromotionCode $p): array
    {
        $fecha = fn ($v) => $v?->timezone('America/Lima')->toIso8601String();

        return [
            'id' => $p->id,
            'codigo' => $p->code,
            'nombre' => $p->name,
            'descripcion' => $p->description,
            'tipo' => $p->discount_type,
            'valor' => (float) $p->discount_value,
            'aplica_a' => $p->applies_to,
            'monto_minimo' => $p->min_amount !== null ? (float) $p->min_amount : null,
            'tope' => $p->max_discount !== null ? (float) $p->max_discount : null,
            'inicio' => $fecha($p->starts_at),
            'fin' => $fecha($p->ends_at),
            'limite_usos' => $p->usage_limit,
            'usos' => (int) ($p->redemptions_count ?? $p->redemptions()->count()),
            'activo' => (bool) $p->active,
            'estado' => $p->estado(),
            'cliente_id' => $p->target_cliente_id,
            'cliente' => $p->targetCliente?->nombre_completo ?: $p->targetCliente?->nombre,
            'creado_por' => $p->creator?->name,
        ];
    }
}
