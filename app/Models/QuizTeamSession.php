<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $team_id
 * @property int $quiz_id
 * @property int $started_by
 * @property string $status
 * @property int $question_index
 * @property int $score
 * @property int $duration_minutes
 * @property Carbon $started_at
 * @property Carbon|null $finished_at
 * @property array<int, array{id: int, name: string}> $roster_snapshot
 * @property array<int, array{prompt: string, choices: array<string, string>, answer?: string, answers?: array<int, string>, explanation?: string, _images?: array{prompt?: list<string>, choices?: array<array-key, list<string>>, explanation?: list<string>}}> $questions_snapshot
 * @property string $roster_key
 * @property array<int, string>|null $final_answers
 * @property array<int, array<int, string>> $answer_selections
 */
class QuizTeamSession extends Model
{
    protected $fillable = [
        'team_id', 'quiz_id', 'started_by', 'status', 'question_index', 'score',
        'duration_minutes', 'started_at', 'finished_at', 'roster_snapshot', 'questions_snapshot', 'roster_key', 'final_answers', 'answer_selections',
    ];

    protected function casts(): array
    {
        return [
            'question_index' => 'integer',
            'score' => 'integer',
            'duration_minutes' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'roster_snapshot' => 'array',
            'questions_snapshot' => 'array',
            'final_answers' => 'array',
            'answer_selections' => 'array',
        ];
    }

    /** @return BelongsTo<QuizTeam, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(QuizTeam::class, 'team_id');
    }

    /** @return BelongsTo<Quiz, $this> */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }
}
