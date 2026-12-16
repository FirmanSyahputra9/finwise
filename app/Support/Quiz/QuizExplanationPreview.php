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

        return self::formattedHtml((string) ($question['explanation'] ?? ''), $labels);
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
        $labels = collect($question['answers'] ?? [])->map(function ($answer) use ($choiceIds, $labelStyle): string {
            $index = array_search((string) $answer, $choiceIds, true);

            return $index === false ? (string) $answer : QuizScoring::choiceDisplayLabel($index, $labelStyle);
        })->all();

        return self::formattedHtml((string) ($question['explanation'] ?? ''), $labels);
    }

    /** @param array<int, string> $labels */
    private static function formattedHtml(string $explanation, array $labels): HtmlString
    {
        $token = chr(64).'jawaban';
        $escapedExplanation = e($explanation);
        if ($labels === [] || ! str_contains(strtolower($explanation), $token)) {
            return new HtmlString($escapedExplanation);
        }

        $escapedLabel = e(implode(', ', $labels));
        $html = preg_replace_callback(
            '/'.preg_quote($token, '/').'/i',
            static fn (): string => '<span class="font-semibold user-text-color-control">'.$escapedLabel.'</span>',
            $escapedExplanation,
        );

        return new HtmlString($html ?? $escapedExplanation);
    }
}
