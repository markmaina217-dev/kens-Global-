<?php

namespace App\Notifications;

use App\Models\WorkerChallenge;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CriticalWorkerChallengeAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly int $challengeId)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('KensGlobal: critical welfare report requires review')
            ->greeting('Authorized welfare team,')
            ->line('A critical worker welfare report requires immediate review.')
            ->line('Sign in to KensGlobal to review the restricted case. This alert does not mean the emergency has been resolved.');
    }

    /** @return array<string, int|string> */
    public function toArray(object $notifiable): array
    {
        return ['type' => 'critical_worker_challenge', 'case_id' => $this->challengeId];
    }
}
