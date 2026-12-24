<?php

namespace App\Support\Quiz;

class QuizTextImporter
{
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
                $questions[] = $current;
            }

            $current = null;
        };

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $normalizedLine = trim($line);

            if ($normalizedLine === '') {
                if ($current !== null) {
                    if ($readingExplanation && $current['explanation'] !== '') {
                        $current['explanation'] .= "\n";
                    } elseif ($current['choices'] !== []) {
                        $lastChoice = array_key_last($current['choices']);
                        $current['choices'][$lastChoice] .= "\n";
                    } elseif ($current['prompt'] !== '') {
                        $current['prompt'] .= "\n";
                    }
                }

                continue;
            }

            if (preg_match('/^(?:soal\s*)?\d{1,3}\s*[.)]\s*(.+)$/iu', $normalizedLine, $match) === 1) {
                $commit();
                $current = ['prompt' => trim($match[1]), 'choices' => [], 'answers' => [], 'explanation' => ''];
                $readingExplanation = false;

                continue;
            }

            if (! $current) {
                if (preg_match('/^(?:kunci(?:\s+jawaban)?|jawaban|answer)\s*[:\-]/iu', $normalizedLine) === 1
                    || preg_match('/^(?:\([A-E]\)|[A-E][.)])\s*/iu', $normalizedLine) === 1) {
                    continue;
                }

                // The first question in pasted/OCR text is often missing its number.
                $current = ['prompt' => $normalizedLine, 'choices' => [], 'answers' => [], 'explanation' => ''];

                continue;
            }

            if (preg_match('/^pertanyaan\s*:\s*(.*)$/iu', $normalizedLine, $match) === 1) {
                $current['prompt'] .= ($current['prompt'] === '' ? '' : "\n").$match[1];
                $readingExplanation = false;

                continue;
            }

            if (preg_match('/^(?:kunci(?:\s+jawaban)?|jawaban|answer)\s*[:\-]\s*(.+)$/iu', $normalizedLine, $match) === 1) {
                $answerText = preg_replace('/\b(?:dan|and)\b/iu', '', $match[1]) ?? $match[1];
                preg_match_all('/(?<![A-Z])[A-E](?![A-Z])/iu', $answerText, $answerMatches);
                $current['answers'] = array_values(array_unique(array_map('strtoupper', $answerMatches[0])));
                $readingExplanation = false;

                continue;
            }

            if (preg_match('/^(?:pembahasan|penjelasan|alasan|reason)\s*[:\-]\s*(.*)$/iu', $normalizedLine, $match) === 1) {
                $current['explanation'] = trim($match[1]);
                $readingExplanation = true;

                continue;
            }

            if (preg_match('/^(?:\(([A-E])\)|([A-E])[.)])\s*(.+)$/iu', $normalizedLine, $match) === 1) {
                $letter = strtoupper($match[1] !== '' ? $match[1] : $match[2]);
                $current['choices'][$letter] = trim($match[3]);
                $readingExplanation = false;

                continue;
            }

            if ($readingExplanation) {
                $current['explanation'] .= ($current['explanation'] === '' ? '' : "\n").$line;
            } elseif ($current['choices'] === []) {
                $current['prompt'] .= ($current['prompt'] === '' ? '' : "\n").$line;
            } else {
                $lastChoice = array_key_last($current['choices']);
                $current['choices'][$lastChoice] .= "\n".$line;
            }
        }

        $commit();

        return array_slice($questions, 0, 100);
    }

    /** @return array{title: string, description: string, duration_minutes: int|null, question_number_navigation: bool, questions: array<int, array{prompt: string, choices: array<string, string>, answers: array<int, string>, explanation: string}>} */
    public function parseQuizText(string $text): array
    {
        $title = '';
        $description = '';
        $durationMinutes = null;
        $questionNumberNavigation = false;
        $questionLines = [];

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $sourceLine = $line;
            $normalizedLine = trim($line);
            $line = $normalizedLine;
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

            if (preg_match('/^navigasi\s+nomor\s+soal\s*:\s*(.*?)$/iu', $line, $match) === 1) {
                $questionNumberNavigation = in_array(mb_strtolower(trim($match[1])), ['ya', 'aktif', 'true', '1'], true);

                continue;
            }

            $questionLines[] = $sourceLine;
        }

        return [
            'title' => $title,
            'description' => $description,
            'duration_minutes' => $durationMinutes,
            'question_number_navigation' => $questionNumberNavigation,
            'questions' => $this->parseQuestions(implode("\n", $questionLines)),
        ];
    }
}
