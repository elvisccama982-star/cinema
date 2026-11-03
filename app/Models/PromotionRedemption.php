<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionRedemption extends Model
{
    protected $fillable = [
        'promotion_code_id',
        'cliente_id',
        'alquiler_id',
        'venta_id',
        'used_by',
        'customer_name',
        'customer_dni',
        'applies_to',
        'original_amount',
        'discount_amount',
        'final_amount',
        'used_at',
    ];

    protected function casts(): array
    {
        return [
            'original_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'final_amount' => 'decimal:2',
            'used_at' => 'datetime',
        ];
    }

    public function promotionCode(): BelongsTo
    {
        return $this->belongsTo(PromotionCode::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function alquiler(): BelongsTo
    {
        return $this->belongsTo(Alquiler::class);
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }

    public function operador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'used_by');
    }
}
