<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class ChatActivityNotification extends Notification
{
    /**
     * @param  'connection_request'|'connection_accepted'|'group_added'|'group_removed'  $event
     * @param  array<string, int|string>  $details
     */
    public function __construct(private readonly string $event, private readonly array $details) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $data = [
            'type' => $this->event === 'connection_request' ? 'chat_connection_request' : 'chat_activity',
            'title_key' => 'chat_'.$this->event.'_title',
            'message_key' => 'chat_'.$this->event.'_message',
            'message_params' => $this->details,
        ];

        if ($this->event === 'connection_request') {
            $data['connection_id'] = (int) $this->details['connection_id'];
            $data['sender_id'] = (int) $this->details['sender_id'];
            unset($data['message_params']['connection_id']);
            unset($data['message_params']['sender_id']);
        }

        return $data;
    }
}
