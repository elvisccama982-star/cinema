<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    public static function log(string $action, ?Model $subject = null, array $metadata = [], ?string $description = null): void
    {
        $actor = auth()->user();

        AuditLog::create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject?->getKey(),
            'subject_label' => self::resolveSubjectLabel($subject),
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }

    private static function resolveSubjectLabel(?Model $subject): ?string
    {
        if (! $subject) {
            return null;
        }

        // Nunca se guarda el valor de un código secreto como etiqueta
        if ($subject instanceof \App\Models\AdminCode) {
            return 'Código admin';
        }

        foreach (['name', 'nombre', 'titulo', 'code'] as $attribute) {
            if (filled($subject->getAttribute($attribute))) {
                return (string) $subject->getAttribute($attribute);
            }
        }

        return class_basename($subject) . ' #' . $subject->getKey();
    }
}
