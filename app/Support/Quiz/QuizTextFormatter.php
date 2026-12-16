<?php

namespace App\Support\Quiz;

use Illuminate\Support\HtmlString;

class QuizTextFormatter
{
    public static function render(string $text, ?string $answerLabel = null): HtmlString
    {
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [$text];
        $blocks = [];
        $current = null;
        $hasList = false;

        foreach ($lines as $line) {
            if ($line === '') {
                self::pushBlock($blocks, $current);
                $blocks[] = ['text' => '', 'indent' => null, 'blank' => true];

                continue;
            }

            if (preg_match('/^([ \\t]*(?:[-\\x{2013}\\x{2014}\\x{2022}*+]\\h+|\\d+[.)]\\h+))/u', $line, $matches) === 1) {
                self::pushBlock($blocks, $current);
                preg_match_all('/./u', $matches[1], $prefixCharacters);
                $indent = number_format(count($prefixCharacters[0]) * 0.55, 2, '.', '');
                $current = ['text' => $line, 'indent' => $indent, 'blank' => false];
                $hasList = true;

                continue;
            }

            if ($current === null) {
                $current = ['text' => $line, 'indent' => null, 'blank' => false];
            } else {
                $current['text'] .= "\n".$line;
            }
        }

        self::pushBlock($blocks, $current);
        if (! $hasList) {
            return new HtmlString(self::inline($text, $answerLabel));
        }

        $html = '';
        foreach ($blocks as $block) {
            if ($block['blank']) {
                $html .= '<span class="quiz-hanging-empty-line"></span>';

                continue;
            }

            $content = self::inline($block['text'], $answerLabel);
            if ($block['indent'] !== null) {
                $html .= '<span class="block quiz-hanging-list-item" style="--quiz-hanging-indent:'.$block['indent'].'em">'.$content.'</span>';
            } else {
                $html .= '<span class="block">'.$content.'</span>';
            }
        }

        return new HtmlString($html);
    }

    /** @param array<int, array{text: string, indent: string|null, blank: bool}> $blocks
     * @param  array{text: string, indent: string|null, blank: bool}|null  $block
     */
    private static function pushBlock(array &$blocks, ?array &$block): void
    {
        if ($block !== null) {
            $blocks[] = $block;
            $block = null;
        }
    }

    private static function inline(string $text, ?string $answerLabel): string
    {
        $escaped = e($text);
        if ($answerLabel === null || ! str_contains(strtolower($text), chr(64).'jawaban')) {
            return $escaped;
        }

        $escapedLabel = e($answerLabel);

        return preg_replace_callback(
            '/@jawaban/i',
            static fn (): string => '<span class="font-semibold user-text-color-control">'.$escapedLabel.'</span>',
            $escaped,
        ) ?? $escaped;
    }
}
