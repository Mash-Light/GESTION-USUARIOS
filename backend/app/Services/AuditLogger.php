<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogger
{
    public function record(Request $request, ?User $actor, ?User $subject, string $event, string $result, array $context = []): void
    {
        AuditEvent::query()->create([
            'actor_id' => $actor?->id,
            'subject_id' => $subject?->id,
            'event' => $event,
            'result' => $result,
            'context' => array_merge($context, array_filter([
                'ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 240),
            ])),
            'created_at' => now(),
        ]);
    }
}
