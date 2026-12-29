<?php

namespace App\Listeners;

use App\Models\LoginHistory;
use Illuminate\Auth\Events\Failed;
use Illuminate\Http\Request;

class RecordFailedLogin
{
    public function __construct(private readonly Request $request)
    {
    }

    public function handle(Failed $event): void
    {
        LoginHistory::create([
            'user_id' => $event->user?->getAuthIdentifier(),
            'email_address' => isset($event->credentials['email']) ? mb_strtolower((string) $event->credentials['email']) : null,
            'successful' => false,
            'reason' => 'invalid_credentials',
            'ip_address' => $this->request->ip(),
            'user_agent' => mb_substr((string) $this->request->userAgent(), 0, 1000),
            'attempted_at' => now(),
        ]);
    }
}
