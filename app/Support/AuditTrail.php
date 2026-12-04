<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class AuditTrail
{
    public static function record(
        string $action,
        string $subjectType,
        ?int $subjectId,
        ?string $subjectName,
        ?string $description = null,
        ?string $reason = null,
        array $metadata = []
    ): void {
        AuditLog::create([
            'actor_user_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'subject_name' => $subjectName,
            'description' => $description,
            'reason' => $reason,
            'metadata' => $metadata !== [] ? $metadata : null,
            'ip_address' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 2000),
            'created_at' => now('UTC'),
        ]);
    }
}
