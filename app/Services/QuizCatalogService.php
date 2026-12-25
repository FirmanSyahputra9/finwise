<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\User;
use App\Support\Quiz\QuizRankingQuery;
use Illuminate\Database\Eloquent\Builder;

class QuizCatalogService
{
    /** @return array{data: list<array<string, mixed>>, meta: array{page: int, per_page: int, total: int, last_page: int}} */
    public function list(User $viewer, ?string $search, string $creator, int $page): array
    {
        $query = Quiz::query()->with('user:id,name')
            ->when($creator === 'mine', fn (Builder $builder) => $builder->where('user_id', $viewer->id))
            ->when($creator === 'others', fn (Builder $builder) => $builder->where('user_id', '!=', $viewer->id));

        if ($search !== null && trim($search) !== '') {
            $contains = '%'.addcslashes(trim($search), '%_\\').'%';
            $query->where(function (Builder $builder) use ($contains): void {
                $builder->where('title', 'like', $contains)
                    ->orWhere('description', 'like', $contains)
                    ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $contains));
            });
        }

        $results = $query->latest('id')->paginate(10, ['*'], 'page', $page);

        return [
            'data' => array_values($results->getCollection()->map(fn (Quiz $quiz): array => $this->summary($quiz))->all()),
            'meta' => [
                'page' => $results->currentPage(),
                'per_page' => $results->perPage(),
                'total' => $results->total(),
                'last_page' => $results->lastPage(),
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function detail(Quiz $quiz): array
    {
        return $this->summary($quiz) + [
            'preview_settings' => [
                'categorized' => (bool) ($quiz->settings['categorized'] ?? false),
                'randomize_questions' => (bool) ($quiz->settings['randomize_questions'] ?? false),
                'randomize_choices' => (bool) ($quiz->settings['randomize_choices'] ?? false),
                'immediate_correction' => (bool) ($quiz->settings['immediate_correction'] ?? false),
                'final_correction' => (bool) ($quiz->settings['final_correction'] ?? false),
            ],
            'category_count' => count($quiz->categories ?? []),
        ];
    }

    /** @return array{data: list<array<string, mixed>>, meta: array{page: int, per_page: 3, total: int, last_page: int}} */
    public function popular(int $page): array
    {
        $query = QuizRankingQuery::popularQuizzes();
        $total = (clone $query)->count('quizzes.id');
        $lastPage = max(1, (int) ceil($total / 3));
        $page = min($page, $lastPage);
        $results = $query->paginate(3, ['*'], 'page', $page);
        $data = array_values($results->getCollection()->map(function (Quiz $quiz): array {
            return $this->summary($quiz) + ['player_count' => (int) $quiz->getAttribute('player_count')];
        })->all());

        return [
            'data' => $data,
            'meta' => ['page' => $page, 'per_page' => 3, 'total' => $total, 'last_page' => $lastPage],
        ];
    }

    /** @return array<string, mixed> */
    private function summary(Quiz $quiz): array
    {
        $quiz->loadMissing('user:id,name');

        return [
            'id' => (int) $quiz->id,
            'title' => $quiz->title,
            'description' => $quiz->description,
            'duration_minutes' => (int) $quiz->duration_minutes,
            'selected_question_count' => $quiz->selectedQuestionCount(),
            'creator' => ['id' => (int) $quiz->user_id, 'name' => $quiz->user->name],
            'created_at' => $quiz->created_at?->toISOString(),
        ];
    }
}
