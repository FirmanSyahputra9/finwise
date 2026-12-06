<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloomGardenSave extends Model
{
    protected $fillable = [
        'user_id',
        'game_state',
        'profile',
        'nickname',
        'total_coins_earned',
        'season_coins_earned',
        'season_started_at',
    ];

    protected function casts(): array
    {
        return [
            'game_state' => 'array',
            'profile' => 'array',
            'total_coins_earned' => 'integer',
            'season_coins_earned' => 'integer',
            'season_started_at' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
