<?php

namespace App\Support\Quiz;

use Illuminate\Support\HtmlString;

class QuizExplanationPreview
{
    /** @param array<string, mixed> $question */
    public static function legacyHtml(array $question): HtmlString
    {
        $answers = array_map('strval', $question['answers'] ?? []);
        $labels = array_values(array_filter(
            array_keys($question['choices'] ?? []),
            static fn ($letter): bool => in_array((string) $letter, $answers, true),
        ));

        return QuizTextFormatter::render(
            (string) ($question['explanation'] ?? ''),
            $labels === [] ? null : implode(', ', $labels),
            $question['_images']['explanation'] ?? [],
        );
    }

    /** @param array<string, mixed> $question
     * @param  array<string, mixed>  $category
     * @param  array<string, mixed>  $settings
     */
    public static function categorizedHtml(array $question, array $category, array $settings): HtmlString
    {
        $labelStyle = (string) ($settings['choice_label'] ?? 'ABC');
        if (! ($settings['same_choice_label'] ?? true)) {
            $questionStyle = (string) ($question['choice_label'] ?? 'inherit');
            $categoryStyle = (string) ($category['choice_label'] ?? 'inherit');
            $labelStyle = in_array($questionStyle, ['ABC', '123', 'abc'], true)
                ? $questionStyle
                : (in_array($categoryStyle, ['ABC', '123', 'abc'], true) ? $categoryStyle : $labelStyle);
        }

        $choiceIds = array_map('strval', array_keys($question['choices'] ?? []));
        $answers = $question['answers'] ?? [];
        $answerIds = is_array($answers) ? array_map(static fn (mixed $answer): string => (string) $answer, $answers) : [];
        $labels = [];
        foreach ($answerIds as $answer) {
            $index = array_search($answer, $choiceIds, true);
            $labels[] = $index === false ? $answer : QuizScoring::choiceDisplayLabel($index, $labelStyle);
        }

        return QuizTextFormatter::render(
            (string) ($question['explanation'] ?? ''),
            $labels === [] ? null : implode(', ', $labels),
            $question['_images']['explanation'] ?? [],
        );
    }
}
