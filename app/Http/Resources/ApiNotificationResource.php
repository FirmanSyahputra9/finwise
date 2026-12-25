<?php

namespace App\Http\Resources;

use App\Models\DatabaseNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DatabaseNotification */
class ApiNotificationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $data = $this->data;

        return [
            'id' => $this->id,
            'type' => is_string($data['type'] ?? null) ? $data['type'] : 'general',
            'title_key' => is_string($data['title_key'] ?? null) ? $data['title_key'] : null,
            'message_key' => is_string($data['message_key'] ?? null) ? $data['message_key'] : null,
            'created_at' => $this->created_at?->toISOString(),
            'read_at' => $this->read_at?->toISOString(),
        ];
    }
}
