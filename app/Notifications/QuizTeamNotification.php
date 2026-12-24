<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class QuizTeamNotification extends Notification
{
    /** @param array{team: string, actor: string, team_id?: int} $details */
    public function __construct(private readonly string $event, private readonly array $details) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->event === 'invited' ? 'quiz_team_invitation' : 'quiz_team_update',
            'title_key' => 'quiz_team_notification_'.$this->event.'_title',
            'message_key' => 'quiz_team_notification_'.$this->event.'_message',
            'message_params' => $this->details,
        ];
    }
}
