<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string|null $description
 * @property int $duration_minutes
 * @property array<int, array<string, mixed>> $questions
 * @property array<string, mixed>|null $settings
 * @property array<int, array<string, mixed>>|null $categories
 * @property array<int, array<string, mixed>>|null $question_bank
 */
class Quiz extends Model
{
    protected $fillable = ['user_id', 'title', 'description', 'questions', 'duration_minutes', 'settings', 'categories', 'question_bank'];

    protected function casts(): array
    {
        return [
            'questions' => 'array',
            'duration_minutes' => 'integer',
            'settings' => 'array',
            'categories' => 'array',
            'question_bank' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<QuizAttempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    /** @return HasMany<QuizImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(QuizImage::class);
    }

    /** @return HasMany<QuizRoom, $this> */
    public function rooms(): HasMany
    {
        return $this->hasMany(QuizRoom::class);
    }

    public function selectedQuestionCount(): int
    {
        if (! ($this->settings['categorized'] ?? false)) {
            return count($this->questions ?? []);
        }

        return array_sum(array_map(static fn (array $category): int => ($category['show_count'] ?? null) === null
            ? count($category['questions'] ?? [])
            : (int) $category['show_count'], $this->question_bank ?? []));
    }
}
