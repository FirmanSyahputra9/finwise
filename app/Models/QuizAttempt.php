<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string, mixed>|null $result_snapshot
 * @property float|null $score_points
 * @property float|null $max_score_points
 * @property non-negative-int|null $duration_seconds
 */
class QuizAttempt extends Model
{
    protected $fillable = ['quiz_id', 'quiz_room_id', 'user_id', 'score', 'total_questions', 'status', 'duration_seconds', 'score_points', 'max_score_points', 'result_snapshot'];

    protected function casts(): array
    {
        return [
            'score_points' => 'decimal:2',
            'max_score_points' => 'decimal:2',
            'duration_seconds' => 'integer',
            'result_snapshot' => 'array',
        ];
    }

    /** @return BelongsTo<Quiz, $this> */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<QuizRoom, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(QuizRoom::class, 'quiz_room_id');
    }
}
