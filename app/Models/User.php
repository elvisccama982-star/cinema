<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable;
    use HasRoles;

    /**
     * Los atributos que son asignables masivamente.
     *
     * @var array<string>
     */
    protected $fillable = [
        'name',
        'username',
        'sucursal_id',
        'email',
        'password',
        'foto',
        'activo',
        'last_login_at',
        'failed_login_attempts',
        'locked_at',
        'force_password_change',
        'password_changed_at',
        'temporary_password_assigned_at',
    ];

    /**
     * Los atributos que deberian ser ocultados para la serializacion.
     *
     * @var array<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Los atributos que deberian ser convertidos a un tipo especifico.
     *
     * @var array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
            'last_login_at' => 'datetime',
            'locked_at' => 'datetime',
            'force_password_change' => 'boolean',
            'password_changed_at' => 'datetime',
            'temporary_password_assigned_at' => 'datetime',
        ];
    }

    /**
     * Obtener la URL publica de la foto del usuario.
     */
    public function getFotoUrlAttribute()
    {
        return asset('storage/' . $this->foto);
    }

    public function ventasRegistradas()
    {
        return $this->hasMany(Venta::class, 'user_id');
    }

    public function ventasCobradas()
    {
        return $this->hasMany(Venta::class, 'charged_by');
    }

    public function serviciosRegistrados()
    {
        return $this->hasMany(Alquiler::class, 'user_id');
    }

    public function cobrosRegistrados()
    {
        return $this->hasMany(Cobro::class, 'user_id');
    }

    public function cajasAperturadas()
    {
        return $this->hasMany(Caja::class, 'user_id');
    }

    public function cajasCerradas()
    {
        return $this->hasMany(Caja::class, 'closed_by');
    }

    public function movimientosStock()
    {
        return $this->hasMany(MovimientoStock::class, 'user_id');
    }

    public function accessLogs()
    {
        return $this->hasMany(AccessLog::class, 'user_id');
    }

    public function accessActions()
    {
        return $this->hasMany(AccessLog::class, 'actor_id');
    }

    public function mobileTokens(): HasMany
    {
        return $this->hasMany(MobileApiToken::class);
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    public function getIsLockedAttribute(): bool
    {
        return $this->locked_at !== null;
    }
}
