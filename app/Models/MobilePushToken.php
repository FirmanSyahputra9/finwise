<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property int $user_id */
class MobilePushToken extends Model
{
    protected $fillable = ['user_id', 'token_hash', 'token', 'platform'];

    protected function casts(): array
    {
        return ['token' => 'encrypted'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
