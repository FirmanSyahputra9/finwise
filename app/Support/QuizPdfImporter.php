<?php

namespace App\Support;

use RuntimeException;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Document;
use Smalot\PdfParser\Parser;

class QuizPdfImporter
{
    public const MAX_PAGES = 500;

    public const MAX_SELECTED_PAGES = 50;

    public const MAX_TEXT_LENGTH = 150000;

    /**
     * Extract embedded PDF text. Scanned pages intentionally produce no text;
     * this feature does not perform OCR.
     */
    public function pageCount(string $path): int
    {
        $document = $this->parseDocument($path);
        $pageCount = count($document->getPages());

        if ($pageCount > self::MAX_PAGES) {
            throw new RuntimeException('page_limit');
        }

        return $pageCount;
    }

    /** @param array<int, int> $selectedPages */
    public function extractPages(string $path, array $selectedPages): string
    {
        if (count($selectedPages) < 1 || count($selectedPages) > self::MAX_SELECTED_PAGES) {
            throw new RuntimeException('selection_limit');
        }

        $document = $this->parseDocument($path);
        $pages = $document->getPages();
        if (count($pages) > self::MAX_PAGES) {
            throw new RuntimeException('page_limit');
        }

        $textPages = [];
        foreach ($selectedPages as $pageNumber) {
            $page = $pages[$pageNumber - 1] ?? null;
            if (! $page) {
                throw new RuntimeException('invalid_page');
            }

            $textPages[] = trim($page->getText());
        }

        $text = trim(implode("\n\n", array_filter($textPages, static fn (string $pageText): bool => $pageText !== '')));
        if ($text === '') {
            throw new RuntimeException('no_text');
        }

        return mb_substr($text, 0, self::MAX_TEXT_LENGTH);
    }

    private function parseDocument(string $path): Document
    {
        $config = new Config;
        $config->setDecodeMemoryLimit(64 * 1024 * 1024);
        $config->setRetainImageContent(false);

        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('read_failed');
        }

        return (new Parser([], $config))->parseFile($path);
    }

    /** @return array<int, array{prompt: string, choices: array<string, string>, answers: array<int, string>, explanation: string}> */
    public function parseQuestions(string $text): array
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;
        $text = preg_replace('/\s*\/n\s*(?=(?:kunci(?:\s+jawaban)?|jawaban|answer)\s*[:\-])/iu', "\n", $text) ?? $text;
        $questions = [];

        /** @var array{prompt: string, choices: array<string, string>, answers: array<int, string>, explanation: string}|null $current */
        $current = null;
        $readingExplanation = false;

        $commit = static function () use (&$questions, &$current): void {
            if ($current && trim($current['prompt']) !== '' && count($current['choices']) >= 1) {
                $current['prompt'] = trim($current['prompt']);
                $questions[] = $current;
            }

            $current = null;
        };

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim(preg_replace('/\s+/u', ' ', $line) ?? $line);

            if ($line === '') {
                continue;
            }

            if (preg_match('/^(?:soal\s*)?\d{1,3}\s*[.)]\s*(.+)$/iu', $line, $match) === 1) {
                $commit();
                $current = ['prompt' => trim($match[1]), 'choices' => [], 'answers' => [], 'explanation' => ''];
                $readingExplanation = false;

                continue;
            }

            if (! $current) {
                if (preg_match('/^(?:kunci(?:\s+jawaban)?|jawaban|answer)\s*[:\-]/iu', $line) === 1
                    || preg_match('/^(?:\([A-E]\)|[A-E][.)])\s*/iu', $line) === 1) {
                    continue;
                }

                // The first question in pasted/OCR text is often missing its number.
                $current = ['prompt' => $line, 'choices' => [], 'answers' => [], 'explanation' => ''];

                continue;
            }

            if (preg_match('/^(?:kunci(?:\s+jawaban)?|jawaban|answer)\s*[:\-]\s*(.+)$/iu', $line, $match) === 1) {
                $answerText = preg_replace('/\b(?:dan|and)\b/iu', '', $match[1]) ?? $match[1];
                preg_match_all('/(?<![A-Z])[A-E](?![A-Z])/iu', $answerText, $answerMatches);
                $current['answers'] = array_values(array_unique(array_map('strtoupper', $answerMatches[0])));
                $readingExplanation = false;

                continue;
            }

            if (preg_match('/^(?:pembahasan|penjelasan|alasan|reason)\s*[:\-]\s*(.*)$/iu', $line, $match) === 1) {
                $current['explanation'] = trim($match[1]);
                $readingExplanation = true;

                continue;
            }

            if (preg_match('/^(?:\(([A-E])\)|([A-E])[.)])\s*(.+)$/iu', $line, $match) === 1) {
                $letter = strtoupper($match[1] !== '' ? $match[1] : $match[2]);
                $current['choices'][$letter] = trim($match[3]);
                $readingExplanation = false;

                continue;
            }

            if ($readingExplanation) {
                $current['explanation'] = trim($current['explanation'].' '.$line);
            } elseif ($current['choices'] === []) {
                $current['prompt'] .= ' '.$line;
            } else {
                $lastChoice = array_key_last($current['choices']);
                $current['choices'][$lastChoice] .= ' '.$line;
            }
        }

        $commit();

        return array_slice($questions, 0, 100);
    }

    /** @return array{title: string, description: string, duration_minutes: int|null, questions: array<int, array{prompt: string, choices: array<string, string>, answers: array<int, string>, explanation: string}>} */
    public function parseQuizText(string $text): array
    {
        $title = '';
        $description = '';
        $durationMinutes = null;
        $questionLines = [];

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim($line);
            if (preg_match('/^(?:judul(?:\s+kuis)?|nama\s+kuis|quiz\s+name|title|クイズ名)\s*[:：]\s*(.*)$/iu', $line, $match) === 1) {
                $title = trim($match[1]);

                continue;
            }

            if (preg_match('/^(?:deskripsi(?:\s+kuis)?|quiz\s+description|description|クイズの説明)\s*[:：]\s*(.*)$/iu', $line, $match) === 1) {
                $description = trim($match[1]);

                continue;
            }

            if (preg_match('/^(?:waktu(?:\s+pengerjaan)?(?:\s*\(menit\))?|time\s+limit(?:\s*\(minutes\))?|duration(?:\s*\(minutes\))?|制限時間（分）|制限時間\(分\))\s*[:：]\s*(\d{1,3})$/iu', $line, $match) === 1) {
                $parsedDuration = (int) $match[1];
                if ($parsedDuration >= 1 && $parsedDuration <= 180) {
                    $durationMinutes = $parsedDuration;
                }

                continue;
            }

            $questionLines[] = $line;
        }

        return [
            'title' => $title,
            'description' => $description,
            'duration_minutes' => $durationMinutes,
            'questions' => $this->parseQuestions(implode("\n", $questionLines)),
        ];
    }
}
