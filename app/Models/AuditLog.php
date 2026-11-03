<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'actor_id',
        'action',
        'subject_type',
        'subject_id',
        'subject_label',
        'description',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    /**
     * Los registros antiguos de cambio de código admin guardaron el código como etiqueta;
     * nunca se muestra.
     */
    public function getSubjectLabelAttribute($value): ?string
    {
        return ($this->attributes['subject_type'] ?? null) === AdminCode::class ? 'Código admin' : $value;
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
