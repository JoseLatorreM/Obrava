<?php

namespace App\Services;

use App\Models\AuditEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function log(
        string $eventType,
        ?Model $auditable = null,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
        ?int $companyId = null,
        ?int $actorId = null,
        ?string $correlationId = null,
    ): AuditEvent {
        return AuditEvent::create([
            'company_id' => $companyId ?? ($auditable?->getAttribute('company_id')),
            'actor_id' => $actorId ?? auth()->id(),
            'event_type' => $eventType,
            'auditable_type' => $auditable ? $auditable::class : null,
            'auditable_id' => $auditable?->getKey(),
            'before_state' => $before,
            'after_state' => $after,
            'reason' => $reason,
            'correlation_id' => $correlationId ?? (string) Str::uuid(),
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
