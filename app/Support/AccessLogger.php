<?php

namespace App\Support;

use App\Models\AccessLog;
use App\Models\User;

class AccessLogger
{
    public static function record(string $event, array $metadata = [], ?User $subject = null, ?User $actor = null): void
    {
        $request = request();
        $actor = $actor ?: auth()->user();
        $sessionId = null;

        if ($request && method_exists($request, 'hasSession') && $request->hasSession()) {
            $sessionId = $request->session()->getId();
        }

        AccessLog::create([
            'user_id' => $subject?->id,
            'actor_id' => $actor?->id,
            'email' => $metadata['email'] ?? $subject?->email,
            'event' => $event,
            'status' => $metadata['status'] ?? 'info',
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'session_id' => $metadata['session_id'] ?? $sessionId,
            'metadata' => $metadata,
            'happened_at' => now('America/Lima'),
        ]);
    }
}
