<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class FinwiseVerifyEmail extends VerifyEmail
{
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject(__('ui.verify_email_mail_subject'))
            ->line(__('ui.verify_email_mail_intro'))
            ->action(__('ui.verify_email_mail_action'), $url)
            ->line(__('ui.verify_email_mail_ignore'));
    }
}
