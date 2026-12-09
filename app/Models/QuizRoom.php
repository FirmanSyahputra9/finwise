<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property int $creator_id
 * @property int $quiz_id
 */
class QuizRoom extends Model
{
    public const LEADERBOARD_VISIBILITIES = ['all_joined', 'completed_only', 'none'];

    public const RESULT_VISIBILITIES = ['all_members', 'completed_only', 'none'];

    protected $fillable = [
        'uuid', 'quiz_id', 'creator_id', 'name', 'welcome_message', 'starts_at', 'ends_at',
        'leaderboard_visibility', 'result_visibility',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    /** @return BelongsTo<Quiz, $this> */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /** @return BelongsToMany<User, $this, Pivot, 'pivot'> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'quiz_room_members')->withPivot('joined_at')->withTimestamps();
    }

    /** @return HasMany<QuizRoomMember, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(QuizRoomMember::class);
    }

    /** @return HasMany<QuizAttempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function status(): string
    {
        if (now()->lt($this->starts_at)) {
            return 'upcoming';
        }

        return now()->lt($this->ends_at) ? 'active' : 'ended';
    }
}
