<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PendingEmailChangeNotification extends Notification
{
    public function __construct(private readonly string $verificationUrl) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('ui.profile_email_verification_subject'))
            ->line(__('ui.profile_email_verification_intro'))
            ->action(__('ui.profile_email_verification_action'), $this->verificationUrl)
            ->line(__('ui.profile_email_verification_expiry'));
    }
}
