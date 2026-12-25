<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class ApiUserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'profile_id' => $this->profileId(),
            'profile_photo_url' => $this->profile_photo_path
                ? route('profile.photo.show', ['path' => $this->profile_photo_path])
                : null,
        ];
    }
}
