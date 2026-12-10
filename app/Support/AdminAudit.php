<?php

namespace App\Support;

use App\Models\AdminAuditEvent;
use App\Models\User;
use Illuminate\Support\Arr;

class AdminAudit
{
    /** @param array<string, mixed> $details */
    public static function record(string $event, ?User $actor = null, ?User $target = null, array $details = []): void
    {
        AdminAuditEvent::create([
            'event' => $event, 'actor_id' => $actor?->id, 'target_id' => $target?->id,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
            'details' => Arr::only($details, ['role_before', 'role_after', 'active_before', 'active_after', 'email_hash', 'invitation_id', 'content_type', 'content_id', 'media_id', 'enquiry_id']),
        ]);
    }
}
