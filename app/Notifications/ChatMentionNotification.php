<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class ChatMentionNotification extends Notification
{
    /** @param array{sender: string, conversation: string} $details */
    public function __construct(private readonly array $details) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'title_key' => 'chat_mention_title',
            'message_key' => 'chat_mention_message',
            'message_params' => $this->details,
        ];
    }
}
