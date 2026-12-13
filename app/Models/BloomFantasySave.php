<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloomFantasySave extends Model
{
    protected $fillable = [
        'user_id',
        'fantasy_state',
    ];

    protected function casts(): array
    {
        return [
            'fantasy_state' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
