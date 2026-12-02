<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string|null $description
 * @property int $duration_minutes
 * @property array<int, array{prompt: string, choices: array<string, string>, answers?: array<int, string>, answer?: string, explanation?: string}> $questions
 */
class Quiz extends Model
{
    protected $fillable = ['user_id', 'title', 'description', 'questions', 'duration_minutes'];

    protected function casts(): array
    {
        return ['questions' => 'array', 'duration_minutes' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
