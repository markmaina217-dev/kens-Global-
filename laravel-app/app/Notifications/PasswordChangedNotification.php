<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordChangedNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly string $changedAt)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your KensGlobal password was changed')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('The password for your KensGlobal account was changed on '.$this->changedAt.'.')
            ->line('If you did not authorize this change, contact KensGlobal support immediately so we can help secure your account.');
    }
}
