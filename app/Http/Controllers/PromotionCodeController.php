<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\PromotionCode;
use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use App\Support\PromotionCodeEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PromotionCodeController extends Controller
{
    protected const VIEW_PERMISSIONS = ['promotions.view', 'promotions.apply'];
    protected const DELETE_PERMISSIONS = ['promotions.delete'];

    public function index(Request $request)
    {
        $this->requireAnyPermission(self::VIEW_PERMISSIONS);

        $search = trim((string) $request->input('search'));
        $status = (string) $request->input('status', 'all');
        $appliesTo = (string) $request->input('applies_to', 'all');
        $promotionCodes = $this->consultaPromociones($search, $status, $appliesTo)->paginate(12)->withQueryString();
        $stats = $this->estadisticasPromociones();

        $recentRedemptions = \App\Models\PromotionRedemption::with(['promotionCode:id,code,name', 'cliente:id,nombre_completo,nombre', 'operador:id,name'])
            ->latest('used_at')
            ->take(8)
            ->get();

        return view('promotions.index', compact(
            'promotionCodes',
            'stats',
            'recentRedemptions',
            'search',
            'status',
            'appliesTo'
        ));
    }

    /** Cupones filtrados por texto, estado y dónde se aplican; la usan la web y la app. */
    protected function consultaPromociones(string $search, string $status, string $appliesTo)
    {
        $ahora = now('America/Lima')->toDateTimeString();

        return PromotionCode::with(['targetCliente:id,nombre_completo,nombre,dni', 'creator:id,name'])
            ->withCount('redemptions')
            ->when($search !== '', function ($builder) use ($search) {
                $builder->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('code', 'like', '%' . $search . '%')
                        ->orWhere('name', 'like', '%' . $search . '%');
                });
            })
            ->when($status === 'active', fn ($builder) => $builder->disponibles())
            ->when($status === 'inactive', fn ($builder) => $builder->where('active', false))
            ->when($status === 'expired', fn ($builder) => $builder->whereNotNull('ends_at')->where('ends_at', '<', $ahora))
            ->when($status === 'scheduled', fn ($builder) => $builder->where('active', true)->where('starts_at', '>', $ahora))
            ->when($status === 'expiring', fn ($builder) => $builder->disponibles()->whereNotNull('ends_at')->where('ends_at', '<=', now('America/Lima')->addDays(5)->toDateTimeString()))
            ->when($status === 'exhausted', fn ($builder) => $builder->where('active', true)->whereNotNull('usage_limit')->whereRaw('usage_limit <= (select count(*) from promotion_redemptions where promotion_redemptions.promotion_code_id = promotion_codes.id)'))
            // Un cupón para "ambos" también sirve en servicios y en ventas
            ->when(in_array($appliesTo, ['services', 'sales'], true), fn ($builder) => $builder->whereIn('applies_to', [$appliesTo, 'both']))
            ->when($appliesTo === 'both', fn ($builder) => $builder->where('applies_to', 'both'))
            ->latest('id');
    }

    protected function estadisticasPromociones(): array
    {
        return [
            'total' => PromotionCode::count(),
            'active' => PromotionCode::disponibles()->count(),
            'expiring' => PromotionCode::disponibles()
                ->whereNotNull('ends_at')
                ->where('ends_at', '<=', now('America/Lima')->addDays(5)->toDateTimeString())
                ->count(),
            'redeemed_today' => \App\Models\PromotionRedemption::whereDate('used_at', now('America/Lima')->toDateString())->count(),
        ];
    }

    /** Datos del cupón listos para guardar (los mismos en crear y editar). */
    protected function datosPromocion(array $data, Request $request): array
    {
        $targetCliente = ! empty($data['target_cliente_id']) ? Cliente::find($data['target_cliente_id']) : null;

        return [
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'applies_to' => $data['applies_to'],
            'min_amount' => $data['min_amount'] ?? null,
            'max_discount' => $data['max_discount'] ?? null,
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'usage_limit' => $data['usage_limit'] ?? null,
            'active' => $request->boolean('active', true),
            'target_cliente_id' => $targetCliente?->id,
            'target_dni' => $targetCliente?->dni,
        ];
    }

    /** Borra el cupón, o lo desactiva si ya se usó. Devuelve el mensaje para el usuario. */
    protected function quitarPromocion(PromotionCode $promotion, string $observacion): string
    {
        if ($promotion->redemptions()->exists()) {
            $promotion->update(['active' => false]);

            AuditLogger::log(
                'promotions.deactivated',
                $promotion,
                [
                    'promotion_code_id' => $promotion->id,
                    'code' => $promotion->code,
                    'observacion_seguridad' => $observacion,
                ],
                'Desactivó un código promocional con historial de uso.'
            );

            return 'El cupón ya se había usado, así que se desactivó para conservar su historial.';
        }

        AuditLogger::log(
            'promotions.deleted',
            $promotion,
            [
                'promotion_code_id' => $promotion->id,
                'code' => $promotion->code,
                'observacion_seguridad' => $observacion,
            ],
            'Eliminó un código promocional.'
        );

        $promotion->delete();

        return 'Cupón eliminado correctamente.';
    }

    public function create()
    {
        $this->requireAnyPermission(['promotions.create']);

        return view('promotions.create', [
            'clientes' => Cliente::orderBy('nombre_completo')->get(['id', 'nombre_completo', 'nombre', 'dni']),
        ]);
    }

    public function store(Request $request)
    {
        $this->requireAnyPermission(['promotions.create']);

        $data = $this->validatePromotion($request);
        $targetCliente = ! empty($data['target_cliente_id']) ? Cliente::find($data['target_cliente_id']) : null;

        $promotion = PromotionCode::create([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'applies_to' => $data['applies_to'],
            'min_amount' => $data['min_amount'] ?? null,
            'max_discount' => $data['max_discount'] ?? null,
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'usage_limit' => $data['usage_limit'] ?? null,
            'active' => $request->boolean('active', true),
            'target_cliente_id' => $targetCliente?->id,
            'target_dni' => $targetCliente?->dni,
            'created_by' => auth()->id(),
        ]);

        AuditLogger::log(
            'promotions.created',
            $promotion,
            [
                'promotion_code_id' => $promotion->id,
                'code' => $promotion->code,
            ],
            'Creó un código promocional.'
        );

        return redirect()->route('promotions.index')->with('success', 'Cupón creado correctamente.');
    }

    public function edit(PromotionCode $promotion)
    {
        $this->requireAnyPermission(['promotions.edit']);

        return view('promotions.edit', [
            'promotion' => $promotion,
            'clientes' => Cliente::orderBy('nombre_completo')->get(['id', 'nombre_completo', 'nombre', 'dni']),
        ]);
    }

    public function update(Request $request, PromotionCode $promotion)
    {
        $this->requireAnyPermission(['promotions.edit']);

        $data = $this->validatePromotion($request, $promotion);
        $targetCliente = ! empty($data['target_cliente_id']) ? Cliente::find($data['target_cliente_id']) : null;

        $promotion->update([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'applies_to' => $data['applies_to'],
            'min_amount' => $data['min_amount'] ?? null,
            'max_discount' => $data['max_discount'] ?? null,
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'usage_limit' => $data['usage_limit'] ?? null,
            'active' => $request->boolean('active', true),
            'target_cliente_id' => $targetCliente?->id,
            'target_dni' => $targetCliente?->dni,
        ]);

        AuditLogger::log(
            'promotions.updated',
            $promotion,
            [
                'promotion_code_id' => $promotion->id,
                'code' => $promotion->code,
            ],
            'Actualizó un código promocional.'
        );

        return redirect()->route('promotions.index')->with('success', 'Cupón actualizado correctamente.');
    }

    public function destroy(Request $request, PromotionCode $promotion)
    {
        $this->requireAnyPermission(self::DELETE_PERMISSIONS);

        $validated = $request->validate([
            'codigo_admin' => 'required|string',
            'observacion_seguridad' => 'required|string|min:8|max:255',
        ], [], [
            'codigo_admin' => 'código admin',
            'observacion_seguridad' => 'motivo',
        ]);

        if (! AdminCodeGuard::validate($validated['codigo_admin'])) {
            return back()->withInput($request->only('observacion_seguridad', '_promotion_action', '_promotion_code', '_promotion_uses'))->with('error', AdminCodeGuard::errorMessage());
        }

        return back()->with('success', $this->quitarPromocion($promotion, $validated['observacion_seguridad']));
    }

    public function validateCode(Request $request): JsonResponse
    {
        $this->requireAnyPermission(['promotions.apply', 'promotions.view', 'services.create', 'sales.create']);

        $validated = $request->validate([
            'code' => 'required|string|max:30',
            'applies_to' => ['required', Rule::in(['services', 'sales'])],
            'amount' => 'required|numeric|min:0.01',
            'cliente_id' => 'nullable|exists:clientes,id',
            'cliente_dni' => 'nullable|digits:8',
        ]);

        try {
            $cliente = ! empty($validated['cliente_id']) ? Cliente::find($validated['cliente_id']) : null;
            $preview = PromotionCodeEngine::preview(
                $validated['code'],
                $validated['applies_to'],
                (float) $validated['amount'],
                $cliente,
                $validated['cliente_dni'] ?? null
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'code' => $preview['promotion']->code,
                    'name' => $preview['promotion']->name,
                    'original_amount' => $preview['original_amount'],
                    'discount_amount' => $preview['discount_amount'],
                    'final_amount' => $preview['final_amount'],
                ],
            ]);
        } catch (\DomainException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    protected function validatePromotion(Request $request, ?PromotionCode $promotion = null): array
    {
        // El código se dicta en caja: siempre en mayúsculas y sin espacios
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        return $request->validate([
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('promotion_codes', 'code')->ignore($promotion?->id)],
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'discount_type' => ['required', Rule::in(['percentage', 'fixed'])],
            'discount_value' => [
                'required',
                'numeric',
                'min:0.01',
                // Un porcentaje no puede superar el 100 %
                Rule::when($request->input('discount_type') === 'percentage', ['max:100']),
            ],
            'applies_to' => ['required', Rule::in(['services', 'sales', 'both'])],
            'min_amount' => 'nullable|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0.01',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'usage_limit' => 'nullable|integer|min:1',
            'target_cliente_id' => 'nullable|exists:clientes,id',
            'active' => 'nullable|boolean',
        ], [
            'code.required' => 'Ingresa el código del cupón.',
            'code.unique' => 'Ya existe un cupón con ese código.',
            'code.max' => 'El código admite como máximo 30 caracteres.',
            'code.regex' => 'El código solo puede tener letras, números, guiones y guiones bajos.',
            'max_discount.min' => 'El tope debe ser mayor a 0, o déjalo vacío para no poner tope.',
            'name.required' => 'Ingresa un nombre para la promoción.',
            'discount_value.required' => 'Ingresa el valor del descuento.',
            'discount_value.min' => 'El descuento debe ser mayor a 0.',
            'discount_value.max' => 'Un descuento por porcentaje no puede superar el 100 %.',
            'ends_at.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la de inicio.',
            'usage_limit.min' => 'El límite de usos debe ser al menos 1.',
        ]);
    }
}
