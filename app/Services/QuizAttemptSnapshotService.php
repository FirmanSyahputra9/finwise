<?php

namespace App\Services;

use App\Models\Quiz;
use App\Support\Quiz\QuizScoring;
use Illuminate\Support\Str;

class QuizAttemptSnapshotService
{
    /** @return array{snapshot: array<string, mixed>, max_score_points_hundredths: int} */
    public function build(Quiz $quiz): array
    {
        $settings = $quiz->settings ?? [];
        if (! ($settings['categorized'] ?? false)) {
            $questions = array_map(static function (array $question): array {
                $answers = $question['answers'] ?? (isset($question['answer']) ? [$question['answer']] : []);

                return [
                    'prompt' => (string) ($question['prompt'] ?? ''),
                    'choices' => array_map(
                        static fn (string|int $id, mixed $text): array => ['id' => (string) $id, 'label' => (string) $id, 'text' => (string) $text],
                        array_keys($question['choices'] ?? []),
                        array_values($question['choices'] ?? []),
                    ),
                    'selected_answers' => [],
                    'correct_answers' => array_values(array_map('strval', $answers)),
                    'explanation' => (string) ($question['explanation'] ?? ''),
                    'images' => $question['_images'] ?? [],
                    'is_correct' => false,
                ];
            }, $quiz->questions ?? []);

            return [
                'snapshot' => ['version' => 1, 'quiz_title' => $quiz->title, 'questions' => $questions],
                'max_score_points_hundredths' => 0,
            ];
        }

        $bank = $quiz->question_bank ?? [];
        $attemptQuestions = [];
        foreach ($bank as $categoryIndex => $category) {
            $categoryQuestions = array_values($category['questions'] ?? []);
            $showCount = isset($category['show_count']) ? (int) $category['show_count'] : null;
            if ($showCount === 0) {
                continue;
            }
            if (($settings['randomize_questions'] ?? false) === true) {
                shuffle($categoryQuestions);
            }
            if (is_int($showCount)) {
                $categoryQuestions = array_slice($categoryQuestions, 0, $showCount);
            }
            foreach ($categoryQuestions as $question) {
                $labelStyle = (string) ($settings['choice_label'] ?? 'ABC');
                if (! ($settings['same_choice_label'] ?? true)) {
                    $categoryLabel = (string) ($category['choice_label'] ?? 'inherit');
                    $questionLabel = (string) ($question['choice_label'] ?? 'inherit');
                    $labelStyle = in_array($questionLabel, ['ABC', '123', 'abc'], true)
                        ? $questionLabel
                        : (in_array($categoryLabel, ['ABC', '123', 'abc'], true) ? $categoryLabel : $labelStyle);
                }
                $choices = [];
                foreach (($question['choices'] ?? []) as $choiceId => $text) {
                    $choices[] = ['id' => (string) $choiceId, 'text' => (string) $text];
                }
                if (($settings['randomize_choices'] ?? false) === true) {
                    shuffle($choices);
                }
                foreach ($choices as $choiceIndex => &$choice) {
                    $choice['label'] = QuizScoring::choiceDisplayLabel($choiceIndex, $labelStyle);
                }
                unset($choice);

                $correctAnswers = array_values(array_map('strval', $question['answers'] ?? []));
                if (($question['choice_points'] ?? []) !== []) {
                    $originalAnswerOrder = array_flip($correctAnswers);
                    usort($correctAnswers, static function (string $left, string $right) use ($question, $originalAnswerOrder): int {
                        $scoreOrder = QuizScoring::pointsToHundredths((string) ($question['choice_points'][$right] ?? '0'))
                            <=> QuizScoring::pointsToHundredths((string) ($question['choice_points'][$left] ?? '0'));

                        return $scoreOrder !== 0 ? $scoreOrder : ($originalAnswerOrder[$left] <=> $originalAnswerOrder[$right]);
                    });
                }
                $attemptQuestions[] = [
                    'category' => (string) $category['name'],
                    'category_index' => (int) $categoryIndex,
                    'category_duration_minutes' => isset($category['duration_minutes']) ? (int) $category['duration_minutes'] : null,
                    'number' => (int) $question['number'],
                    'prompt' => (string) $question['prompt'],
                    'choices' => $choices,
                    'multiple' => ($question['choice_points'] ?? []) !== []
                        ? ($question['choice_selection_mode'] ?? 'single') === 'multiple'
                        : count($correctAnswers) > 1,
                    'correct_answers' => $correctAnswers,
                    'choice_selection_mode' => $question['choice_selection_mode'] ?? 'single',
                    'explanation' => (string) ($question['explanation'] ?? ''),
                    'images' => $question['_images'] ?? [],
                    'points' => (string) ($question['points'] ?? '1'),
                    'selected_answers' => [],
                    'answer_checked' => false,
                ];
                if (($question['choice_points'] ?? []) !== []) {
                    $attemptQuestions[array_key_last($attemptQuestions)]['choice_points'] = array_map('strval', $question['choice_points']);
                }
            }
        }

        abort_if($attemptQuestions === [], 422, 'Kuis ini tidak memiliki soal yang dipilih untuk attempt.');
        $maxScorePointsHundredths = array_sum(array_map(static function (array $question): int {
            if (! isset($question['choice_points'])) {
                return QuizScoring::pointsToHundredths($question['points']);
            }
            $correctPoints = array_map(
                static fn (string $choiceId): int => QuizScoring::pointsToHundredths((string) ($question['choice_points'][$choiceId] ?? '0')),
                $question['correct_answers'] ?? [],
            );

            return ($question['choice_selection_mode'] ?? 'single') === 'single' && $correctPoints !== [] ? max($correctPoints) : array_sum($correctPoints);
        }, $attemptQuestions));

        return [
            'snapshot' => [
                'version' => 1,
                'quiz_title' => $quiz->title,
                'duration_minutes' => $quiz->duration_minutes,
                'settings' => $settings,
                'categories' => array_map(static fn (array $category): string => (string) $category['name'], $bank),
                'questions' => $attemptQuestions,
            ],
            'max_score_points_hundredths' => $maxScorePointsHundredths,
        ];
    }

    /** @param array<string, mixed> $question
     * @return array<string, mixed>
     */
    public function publicQuestion(array $question, int $index): array
    {
        $refs = $question['images'] ?? [];
        $images = $this->imageLinks($refs['prompt'] ?? $refs);
        $choices = array_values($question['choices'] ?? []);
        foreach ($choices as $i => $choice) {
            $ids = $refs['choices'][$choice['id']] ?? [];
            if ($ids !== []) {
                $choices[$i]['images'] = $this->imageLinks($ids);
            }
        }

        return [
            'index' => $index,
            'number' => (int) ($question['number'] ?? ($index + 1)),
            'category' => isset($question['category']) ? (string) $question['category'] : null,
            'category_duration_minutes' => isset($question['category_duration_minutes']) ? (int) $question['category_duration_minutes'] : null,
            'prompt' => (string) ($question['prompt'] ?? ''),
            'choices' => $choices,
            'multiple' => (bool) ($question['multiple'] ?? count($question['correct_answers'] ?? []) > 1),
            'images' => $images,
        ];
    }

    /** @return list<array{id:string,url:string}> */
    public function imageLinks(mixed $ids): array
    {
        $links = [];
        foreach (is_array($ids) ? $ids : [] as $id) {
            if (is_string($id) && Str::isUuid($id)) {
                $links[] = ['id' => $id, 'url' => route('api.v1.quizzes.images.show', ['uuid' => $id])];
            }
        }

        return $links;
    }

    /**
     * @param  array{questions?: list<array<string, mixed>>}  $snapshot
     * @return list<array<string, mixed>>
     */
    public function livewireQuestions(array $snapshot): array
    {
        return array_map(static function (array $question): array {
            unset($question['correct_answers'], $question['choice_points'], $question['explanation'], $question['selected_answers'], $question['answer_checked']);

            return $question;
        }, $snapshot['questions'] ?? []);
    }
}
