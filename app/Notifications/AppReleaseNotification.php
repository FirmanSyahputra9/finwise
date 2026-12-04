<?php

namespace App\Notifications;

use App\Models\AppRelease;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AppReleaseNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly AppRelease $release) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'app_release',
            'title_key' => 'app_release_notification_title',
            'message_key' => 'app_release_notification_message',
            'message_params' => ['version' => $this->release->version],
            'release_id' => $this->release->id,
        ];
    }
}
