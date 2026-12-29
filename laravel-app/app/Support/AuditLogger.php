<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogger
{
    public function record(Request $request, string $action, ?Model $subject = null, array $metadata = []): AuditLog
    {
        return AuditLog::create([
            'actor_id' => $request->user()?->getAuthIdentifier(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 1000),
            'metadata' => $metadata,
        ]);
    }

    public function access(Request $request, Model $subject, string $purpose): void
    {
        \App\Models\DataAccessLog::create([
            'actor_id' => $request->user()?->getAuthIdentifier(),
            'resource_type' => $subject->getMorphClass(),
            'resource_id' => $subject->getKey(),
            'purpose' => $purpose,
            'ip_address' => $request->ip(),
        ]);
    }
}
