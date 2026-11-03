<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromotionCode extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'discount_type',
        'discount_value',
        'applies_to',
        'min_amount',
        'max_discount',
        'starts_at',
        'ends_at',
        'usage_limit',
        'active',
        'target_cliente_id',
        'target_dni',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'min_amount' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function targetCliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'target_cliente_id');
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(PromotionRedemption::class);
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    /**
     * Los que realmente se pueden canjear ahora: activos, en fecha y con usos disponibles.
     */
    public function scopeDisponibles($query)
    {
        $ahora = now('America/Lima')->toDateTimeString();

        return $query
            ->where('active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $ahora))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $ahora))
            ->where(fn ($q) => $q->whereNull('usage_limit')->orWhereRaw('usage_limit > (select count(*) from promotion_redemptions where promotion_redemptions.promotion_code_id = promotion_codes.id)'));
    }

    /**
     * Estado real del cupón: "activo" en la base de datos no significa que se pueda usar.
     */
    public function estado(): string
    {
        $ahora = now('America/Lima');
        $usos = $this->redemptions_count ?? $this->redemptions()->count();

        return match (true) {
            ! $this->active => 'inactive',
            $this->ends_at && $this->ends_at->lt($ahora) => 'expired',
            $this->usage_limit !== null && $usos >= $this->usage_limit => 'exhausted',
            $this->starts_at && $this->starts_at->gt($ahora) => 'scheduled',
            default => 'active',
        };
    }

    public function isAvailableNow(): bool
    {
        if (! $this->active) {
            return false;
        }

        $now = now('America/Lima');

        if ($this->starts_at && $this->starts_at->gt($now)) {
            return false;
        }

        if ($this->ends_at && $this->ends_at->lt($now)) {
            return false;
        }

        if ($this->usage_limit !== null && $this->redemptions()->count() >= $this->usage_limit) {
            return false;
        }

        return true;
    }
}
