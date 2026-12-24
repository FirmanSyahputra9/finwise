<?php

namespace App\Support\Quiz;

use InvalidArgumentException;

class QuizTextParser
{
    /**
     * @return array{
     *   title:string, description:string, duration_minutes:int, settings:array<string, mixed>,
     *   categories:list<array<string, mixed>>,
     *   warnings:array<int, string>
     * }
     */
    public function parseCategorized(string $text): array
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;
        $lines = preg_split('/\R/u', $text) ?: [];
        $categoryLines = [];
        foreach ($lines as $index => $line) {
            if (preg_match('/^\s*kategori\s*:\s*(.*?)\s*$/iu', $line, $match) === 1) {
                $categoryLines[] = [$index, trim($match[1])];
            }
        }

        if ($categoryLines === []) {
            throw new InvalidArgumentException('Format kategori tidak ditemukan.');
        }

        $header = $this->parseHeader(array_slice($lines, 0, $categoryLines[0][0]));
        $categories = [];
        $categoryNames = [];
        foreach ($categoryLines as $index => [$lineNumber, $name]) {
            if ($name === '') {
                throw new InvalidArgumentException('Nama kategori pada blok '.($index + 1).' kosong.');
            }
            $normalizedName = mb_strtolower($name);
            if (in_array($normalizedName, $categoryNames, true)) {
                throw new InvalidArgumentException("Nama kategori '{$name}' muncul lebih dari sekali.");
            }
            $categoryNames[] = $normalizedName;
            $end = $categoryLines[$index + 1][0] ?? count($lines);
            $categoryContent = array_slice($lines, $lineNumber + 1, $end - $lineNumber - 1);
            $categoryChoiceLabel = 'inherit';
            foreach ($categoryContent as $contentIndex => $categoryLine) {
                if (preg_match('/^\s*label\s+pilihan\s+kategori\s*:\s*(.*?)\s*$/iu', $categoryLine, $labelMatch) === 1) {
                    $categoryChoiceLabel = $this->parseChoiceLabel('Label pilihan kategori', $labelMatch[1]);
                    unset($categoryContent[$contentIndex]);
                }
            }
            $categories[] = [
                'name' => $name,
                'choice_label' => $categoryChoiceLabel,
                'questions' => $this->parseCategoryQuestions(array_values($categoryContent), $name),
            ];
        }

        $this->applyShowCounts($header['show'], $categories);
        $this->applyPointRules($header['points'], $categories);
        $this->applyCategoryDurations($header['category_durations'], $categories, $header['duration_minutes'], $header['same_category_duration']);

        if (array_sum(array_map(static fn (array $category): int => $category['show_count'] ?? count($category['questions']), $categories)) === 0) {
            throw new InvalidArgumentException('Tampil: setidaknya satu soal harus dipilih untuk attempt.');
        }
        $categoryDurationTotal = array_sum(array_column($categories, 'duration_minutes'));
        if (! $header['same_category_duration'] && $categoryDurationTotal > 180) {
            throw new InvalidArgumentException('Waktu kategori: jumlah durasi tidak boleh melebihi 180 menit.');
        }
        if ($header['same_category_duration'] && count(array_unique(array_column($categories, 'duration_minutes'))) > 1) {
            throw new InvalidArgumentException('Samakan durasi: semua kategori harus memakai jumlah menit yang sama.');
        }
        if (! $header['same_category_duration']) {
            $header['duration_minutes'] = $categoryDurationTotal;
        }

        $warnings = [];
        foreach ($categories as $categoryIndex => &$category) {
            $count = count($category['questions']);
            $showCount = $category['show_count'];
            if (($showCount === null || $showCount > 0) && $count === 0) {
                throw new InvalidArgumentException("Kategori {$category['name']}: tidak memiliki soal, tetapi diikutkan.");
            }
            if ($showCount !== null && $showCount > $count) {
                throw new InvalidArgumentException("Kategori {$category['name']}: Tampil {$showCount} melebihi bank soal ({$count}).");
            }

            foreach ($category['questions'] as $questionIndex => &$question) {
                if ($category['points_mode'] === 'fixed') {
                    if ($question['inline_points'] !== null) {
                        $warnings[] = "Kategori {$category['name']}, soal ".($questionIndex + 1).': Nilai per soal diabaikan karena kategori memakai nilai tetap.';
                    }
                    $question['points'] = $category['points_value'];
                } else {
                    if ($question['inline_points'] === null) {
                        throw new InvalidArgumentException("Kategori {$category['name']}, soal ".($questionIndex + 1).': Nilai: wajib diisi karena kategori memakai set.');
                    }
                    if (str_contains((string) $question['inline_points'], '=')) {
                        $question['choice_points'] = [];
                        foreach (explode(';', (string) $question['inline_points']) as $pointEntry) {
                            if (preg_match('/^(\d+)=(\d+(?:\.\d{1,2})?)$/', trim($pointEntry), $parts) !== 1) {
                                throw new InvalidArgumentException("Kategori {$category['name']}, soal ".($questionIndex + 1).': format Nilai per pilihan tidak valid.');
                            }
                            $question['choice_points'][(string) (int) $parts[1]] = $this->normalizePoints($parts[2]);
                        }
                        if (array_diff(array_keys($question['choices']), array_keys($question['choice_points'])) !== []
                            || array_diff(array_keys($question['choice_points']), array_keys($question['choices'])) !== []) {
                            throw new InvalidArgumentException("Kategori {$category['name']}, soal ".($questionIndex + 1).': Nilai wajib diisi untuk setiap pilihan.');
                        }
                        $correctChoicePoints = array_intersect_key($question['choice_points'], array_flip($question['answers']));
                        if ($correctChoicePoints === []) {
                            throw new InvalidArgumentException("Kategori {$category['name']}, soal ".($questionIndex + 1).': minimal satu jawaban benar dengan poin lebih dari nol diperlukan.');
                        }
                        $question['points'] = (string) ($question['choice_selection_mode'] === 'single' ? max($correctChoicePoints) : array_sum($correctChoicePoints));
                        $question['points_per_choice'] = true;
                    } else {
                        $question['points'] = $question['inline_points'];
                    }
                }
                unset($question['inline_points']);
            }
            unset($question);
            $category['index'] = $categoryIndex;
        }
        unset($category);

        return [
            'title' => $header['title'],
            'description' => $header['description'],
            'duration_minutes' => $header['duration_minutes'],
            'settings' => [
                'randomize_questions' => $header['randomize_questions'],
                'randomize_choices' => $header['randomize_choices'],
                'choice_label' => $header['choice_label'],
                'same_choice_label' => $header['same_choice_label'],
                'immediate_correction' => $header['immediate_correction'],
                'final_correction' => $header['final_correction'],
                'question_number_navigation' => $header['question_number_navigation'],
                'categorized' => true,
                'custom_category_duration' => true,
                'same_category_duration' => $header['same_category_duration'],
            ],
            'categories' => $categories,
            'warnings' => $warnings,
        ];
    }

    /** @return array<string, mixed> */
    /** @param list<string> $lines
     * @return array<string, mixed>
     */
    private function parseHeader(array $lines): array
    {
        $header = [
            'title' => '', 'description' => '', 'duration_minutes' => 30,
            'randomize_questions' => false, 'randomize_choices' => false,
            'choice_label' => 'ABC', 'same_choice_label' => true, 'immediate_correction' => false,
            'final_correction' => false, 'question_number_navigation' => false, 'show' => null, 'points' => null,
            'category_durations' => null, 'same_category_duration' => false,
        ];

        $descriptionLines = [];
        $readingDescription = false;
        foreach ($lines as $line) {
            if (preg_match('/^\s*deskripsi\s+kuis\s*:\s*(.*?)\s*$/iu', $line, $descriptionMatch) === 1) {
                $descriptionLines = [$descriptionMatch[1]];
                $readingDescription = true;

                continue;
            }
            if ($readingDescription && preg_match('/^\s*waktu\s+pengerjaan\s*\(menit\)\s*:/iu', $line) !== 1) {
                $descriptionLines[] = $line;

                continue;
            }
            $readingDescription = false;
            if (preg_match('/^\s*(.*?)\s*:\s*(.*?)\s*$/u', $line, $match) !== 1) {
                continue;
            }
            $key = mb_strtolower(preg_replace('/\s+/u', ' ', trim($match[1])) ?? trim($match[1]));
            $value = trim($match[2]);
            switch ($key) {
                case 'nama kuis':
                    $header['title'] = $value;
                    break;
                case 'waktu pengerjaan (menit)':
                    if (preg_match('/^\d+$/', $value) !== 1 || (int) $value < 1 || (int) $value > 180) {
                        throw new InvalidArgumentException('Waktu pengerjaan (menit): isi angka dari 1 sampai 180.');
                    }
                    $header['duration_minutes'] = (int) $value;
                    break;
                case 'acak soal':
                    $header['randomize_questions'] = $this->parseBoolean($key, $value);
                    break;
                case 'acak pilihan':
                    $header['randomize_choices'] = $this->parseBoolean($key, $value);
                    break;
                case 'samakan label pilihan':
                    $header['same_choice_label'] = $this->parseBoolean($key, $value);
                    break;
                case 'koreksi langsung':
                    $header['immediate_correction'] = $this->parseBoolean($key, $value);
                    break;
                case 'koreksi akhir':
                    $header['final_correction'] = $this->parseBoolean($key, $value);
                    break;
                case 'navigasi nomor soal':
                    $header['question_number_navigation'] = $this->parseBoolean($key, $value);
                    break;
                case 'label pilihan':
                    $header['choice_label'] = $this->parseChoiceLabel('Label pilihan', $value);
                    break;
                case 'tampil':
                    $header['show'] = $this->parseListSetting($key, $value, false);
                    break;
                case 'nilai':
                    $header['points'] = $this->parseListSetting($key, $value, true);
                    break;
                case 'waktu kategori':
                    $header['category_durations'] = $this->parseListSetting($key, $value, false);
                    break;
                case 'samakan durasi':
                    $header['same_category_duration'] = $this->parseBoolean($key, $value);
                    break;
            }
        }

        $header['description'] = trim(implode("\n", $descriptionLines));

        if ($header['title'] === '') {
            throw new InvalidArgumentException('Nama kuis: judul wajib diisi.');
        }

        return $header;
    }

    private function parseChoiceLabel(string $key, string $value): string
    {
        $label = strtoupper(trim($value));
        if (! in_array($label, ['ABC', '123'], true) && strtolower(trim($value)) !== 'abc') {
            throw new InvalidArgumentException("{$key}: gunakan ABC, 123, atau abc.");
        }

        return trim($value) === 'abc' ? 'abc' : $label;
    }

    private function parseBoolean(string $key, string $value): bool
    {
        return match (mb_strtolower(trim($value))) {
            'ya', 'aktif', 'true', '1' => true,
            'tidak', 'nonaktif', 'false', '0' => false,
            default => throw new InvalidArgumentException(ucfirst($key).': gunakan Ya/Tidak, aktif/nonaktif, true/false, atau 1/0.'),
        };
    }

    /** @return array<int, array{name:string|null, value:int|string}> */
    private function parseListSetting(string $key, string $value, bool $allowSet): array
    {
        if (trim($value) === '') {
            throw new InvalidArgumentException(ucfirst($key).': daftar nilai tidak boleh kosong.');
        }
        $entries = [];
        foreach (explode(';', $value) as $entry) {
            $entry = trim($entry);
            $name = null;
            if (str_contains($entry, '=')) {
                [$name, $entry] = array_map('trim', explode('=', $entry, 2));
                if ($name === '') {
                    throw new InvalidArgumentException(ucfirst($key).': nama kategori kosong.');
                }
            }
            if ($allowSet && mb_strtolower($entry) === 'set') {
                $parsed = 'set';
            } elseif (preg_match($allowSet ? '/^\d+(?:\.\d{1,2})?$/' : '/^\d+$/', $entry) === 1) {
                $parsed = $allowSet ? $this->normalizePoints($entry) : (int) $entry;
            } else {
                throw new InvalidArgumentException(ucfirst($key).": nilai '{$entry}' tidak valid.");
            }
            $entries[] = ['name' => $name, 'value' => $parsed];
        }

        $namedCount = count(array_filter($entries, static fn (array $entry): bool => $entry['name'] !== null));
        if ($namedCount > 0 && $namedCount !== count($entries)) {
            throw new InvalidArgumentException(ucfirst($key).': jangan mencampur format urutan dan nama kategori.');
        }
        $names = array_column(array_filter($entries, static fn (array $entry): bool => $entry['name'] !== null), 'name');
        if (count(array_unique(array_map('mb_strtolower', $names))) !== count($names)) {
            throw new InvalidArgumentException(ucfirst($key).': nama kategori berulang.');
        }

        return $entries;
    }

    /** @param list<array<string, mixed>> $categories
     * @param  list<array{name: string|null, value: int|string}>|null  $setting
     */
    private function applyShowCounts(?array $setting, array &$categories): void
    {
        foreach ($categories as &$category) {
            $category['show_count'] = $setting === null ? null : 0;
        }
        unset($category);
        if ($setting === null) {
            return;
        }
        if (! $this->usesNamedEntries($setting) && count($setting) > count($categories)) {
            throw new InvalidArgumentException('Tampil: jumlah angka melebihi jumlah blok Kategori.');
        }

        foreach ($setting as $index => $entry) {
            $categoryIndex = $entry['name'] === null ? $index : $this->findCategory($categories, $entry['name'], 'Tampil');
            $categories[$categoryIndex]['show_count'] = (int) $entry['value'];
        }
    }

    /** @param list<array<string, mixed>> $categories
     * @param  list<array{name: string|null, value: int|string}>|null  $setting
     */
    private function applyPointRules(?array $setting, array &$categories): void
    {
        foreach ($categories as &$category) {
            $category['points_mode'] = 'fixed';
            $category['points_value'] = '1';
        }
        unset($category);
        if ($setting === null) {
            return;
        }
        if (! $this->usesNamedEntries($setting) && count($setting) > count($categories)) {
            throw new InvalidArgumentException('Nilai: jumlah angka melebihi jumlah blok Kategori.');
        }

        foreach ($setting as $index => $entry) {
            $categoryIndex = $entry['name'] === null ? $index : $this->findCategory($categories, $entry['name'], 'Nilai');
            $categories[$categoryIndex]['points_mode'] = $entry['value'] === 'set' ? 'set' : 'fixed';
            $categories[$categoryIndex]['points_value'] = $entry['value'] === 'set' ? null : (string) $entry['value'];
        }
    }

    /** @param list<array{name:string|null, value:int|string}>|null $setting
     * @param  list<array<string, mixed>>  $categories
     */
    private function applyCategoryDurations(?array $setting, array &$categories, int $durationMinutes, bool $sameDuration): void
    {
        $defaultDuration = $sameDuration ? $durationMinutes : intdiv($durationMinutes, max(1, count($categories)));
        foreach ($categories as $index => &$category) {
            $category['duration_minutes'] = max(1, $defaultDuration + (! $sameDuration && $index < $durationMinutes % max(1, count($categories)) ? 1 : 0));
        }
        unset($category);
        if ($setting === null) {
            return;
        }
        if (! $this->usesNamedEntries($setting) && count($setting) !== count($categories)) {
            throw new InvalidArgumentException('Waktu kategori: jumlah durasi harus sama dengan jumlah kategori.');
        }
        foreach ($setting as $index => $entry) {
            if ($entry['value'] < 1 || $entry['value'] > 180) {
                throw new InvalidArgumentException('Waktu kategori: tiap durasi harus dari 1 sampai 180 menit.');
            }
            $categoryIndex = $entry['name'] === null ? $index : $this->findCategory($categories, $entry['name'], 'Waktu kategori');
            $categories[$categoryIndex]['duration_minutes'] = (int) $entry['value'];
        }
    }

    /** @param array<int, array<string, mixed>> $categories */
    private function findCategory(array $categories, string $name, string $setting): int
    {
        foreach ($categories as $index => $category) {
            if (mb_strtolower(trim($category['name'])) === mb_strtolower(trim($name))) {
                return $index;
            }
        }
        throw new InvalidArgumentException("{$setting}: kategori '{$name}' tidak ditemukan.");
    }

    /** @param array<int, array<string, mixed>> $entries */
    private function usesNamedEntries(array $entries): bool
    {
        return count(array_filter($entries, static fn (array $entry): bool => $entry['name'] !== null)) > 0;
    }

    /** @param list<string> $lines
     * @return list<array<string, mixed>>
     */
    private function parseCategoryQuestions(array $lines, string $categoryName): array
    {
        $blocks = [];
        $current = null;
        $expected = 1;
        foreach ($lines as $lineIndex => $line) {
            if (preg_match('/^\s*(\d+)\.\s*(.*)$/u', $line, $match) === 1
                && (int) $match[1] === $expected
                && ($current === null || ($current['has_question'] && $current['choice_count'] > 0))
                && ! $this->followsNumberedSequence($lines, $lineIndex, $expected)
                && ($current === null || $this->hasQuestionStructureBeforeDuplicateNumber($lines, $lineIndex, $expected))) {
                if ($current !== null) {
                    $blocks[] = $current['lines'];
                }
                $current = ['lines' => [$match[2]], 'has_question' => false, 'choice_count' => 0];
                $expected++;

                continue;
            }
            if ($current !== null) {
                $current['lines'][] = $line;
                if (preg_match('/^\s*pertanyaan\s*:/iu', $line) === 1) {
                    $current['has_question'] = true;
                }
                if (preg_match('/^\s*pilihan\s+\d+\s*\./iu', $line) === 1) {
                    $current['choice_count']++;
                }
            }
        }
        if ($current !== null) {
            $blocks[] = $current['lines'];
        }

        $questions = [];
        foreach ($blocks as $blockIndex => $block) {
            $question = $this->parseQuestion($block, $categoryName, $blockIndex + 1);
            $questions[] = $question;
        }

        return $questions;
    }

    /** @param list<string> $lines */
    private function hasQuestionStructureBeforeDuplicateNumber(array $lines, int $startIndex, int $number): bool
    {
        $hasQuestion = false;

        for ($index = $startIndex + 1, $count = count($lines); $index < $count; $index++) {
            $line = $lines[$index];
            if (preg_match('/^\s*(\d+)\.\s*/u', $line, $match) === 1 && (int) $match[1] === $number) {
                return false;
            }
            if (preg_match('/^\s*pertanyaan\s*:/iu', $line) === 1) {
                $hasQuestion = true;
            } elseif ($hasQuestion && preg_match('/^\s*pilihan\s+\d+\s*\./iu', $line) === 1) {
                return true;
            }
        }

        return false;
    }

    /** @param list<string> $lines */
    private function followsNumberedSequence(array $lines, int $startIndex, int $number): bool
    {
        for ($expected = $number - 1, $index = $startIndex - 1; $expected >= 1; $expected--, $index--) {
            if ($index < 0
                || preg_match('/^\s*'.preg_quote((string) $expected, '/').'\.\s*/u', $lines[$index]) !== 1) {
                return false;
            }
        }

        return $number > 1;
    }

    /** @param list<string> $lines
     * @return array<string, mixed>
     */
    private function parseQuestion(array $lines, string $categoryName, int $number): array
    {
        $context = [];
        $prompt = [];
        $choices = [];
        $explanation = [];
        $section = 'context';
        $inlinePoints = null;
        $choiceLabel = 'inherit';
        $choiceSelectionMode = null;
        $hasQuestion = false;

        foreach ($lines as $line) {
            if (preg_match('/^\s*pertanyaan\s*:\s*(.*)$/iu', $line, $match) === 1) {
                $section = 'prompt';
                $hasQuestion = true;
                $prompt[] = $match[1];
            } elseif (preg_match('/^\s*nilai\s*:\s*(.*?)\s*$/iu', $line, $match) === 1) {
                if (preg_match('/^(?:\d+(?:\.\d{1,2})?|\d+=\d+(?:\.\d{1,2})?(?:;\d+=\d+(?:\.\d{1,2})?)*)$/', trim($match[1])) !== 1) {
                    throw new InvalidArgumentException("Kategori {$categoryName}, soal {$number}: Nilai: harus angka nol atau lebih (maksimal 2 desimal). ");
                }
                $inlinePoints = str_contains($match[1], '=') ? trim($match[1]) : $this->normalizePoints(trim($match[1]));
                $section = 'after_points';
            } elseif (preg_match('/^\s*label\s+pilihan\s+soal\s*:\s*(.*?)\s*$/iu', $line, $match) === 1) {
                $choiceLabel = $this->parseChoiceLabel('Label pilihan soal', $match[1]);
                $section = 'after_points';
            } elseif (preg_match('/^\s*mode\s+jawaban\s*:\s*(satu|single|multi|multiple)\s*$/iu', $line, $match) === 1) {
                $choiceSelectionMode = in_array(mb_strtolower($match[1]), ['multi', 'multiple'], true) ? 'multiple' : 'single';
                $section = 'after_points';
            } elseif (preg_match('/^\s*pilihan\s+(\d+)\s*\.\s*(.*)$/iu', $line, $match) === 1) {
                $id = (string) (int) $match[1];
                if ((int) $id < 1 || array_key_exists($id, $choices)) {
                    throw new InvalidArgumentException("Kategori {$categoryName}, soal {$number}: nomor pilihan duplikat atau tidak valid.");
                }
                $choices[$id] = [$match[2]];
                $section = 'choice:'.$id;
            } elseif (preg_match('/^\s*jawaban\s*:\s*(.*?)\s*$/iu', $line, $match) === 1) {
                $answers = array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;]+/u', $match[1]) ?: []))));
                $section = 'after_answer';
            } elseif (preg_match('/^\s*pembahasan\s*:\s*(.*)$/iu', $line, $match) === 1) {
                $section = 'explanation';
                $explanation[] = $match[1];
            } elseif ($line === '' && $section === 'explanation') {
                $explanation[] = '';
                $section = 'after_explanation';
            } else {
                match (true) {
                    $section === 'context' => $context[] = $line,
                    $section === 'prompt' => $prompt[] = $line,
                    $section === 'explanation' => $explanation[] = $line,
                    str_starts_with($section, 'choice:') => $choices[substr($section, 7)][] = $line,
                    default => null,
                };
            }
        }

        $contextText = implode("\n", $context);
        $promptText = implode("\n", $prompt);
        $promptText = ($contextText !== '' ? $contextText."\n" : '').$promptText;
        if (! $hasQuestion || trim($promptText) === '') {
            throw new InvalidArgumentException("Kategori {$categoryName}, soal {$number}: Pertanyaan wajib diisi.");
        }
        $choiceValues = [];
        foreach ($choices as $id => $parts) {
            $choiceValues[$id] = implode("\n", $parts);
            if (trim($choiceValues[$id]) === '') {
                throw new InvalidArgumentException("Kategori {$categoryName}, soal {$number}: pilihan {$id} kosong.");
            }
        }
        if ($choiceValues === []) {
            throw new InvalidArgumentException("Kategori {$categoryName}, soal {$number}: minimal satu Pilihan diperlukan.");
        }
        $answers ??= [];
        if ($inlinePoints !== null && str_contains($inlinePoints, '=')) {
            $answers = [];
            foreach (explode(';', $inlinePoints) as $entry) {
                [$choiceId, $points] = array_pad(explode('=', trim($entry), 2), 2, '0');
                if ((float) $points > 0) {
                    $answers[] = (string) (int) $choiceId;
                }
            }
        }
        if ($answers === []) {
            throw new InvalidArgumentException("Kategori {$categoryName}, soal {$number}: minimal satu jawaban benar dengan poin lebih dari nol diperlukan.");
        }
        if (array_diff($answers, array_keys($choiceValues)) !== []) {
            throw new InvalidArgumentException("Kategori {$categoryName}, soal {$number}: Jawaban merujuk pilihan yang tidak ada.");
        }

        return [
            'number' => $number,
            'prompt' => $promptText,
            'choices' => $choiceValues,
            'answers' => $answers,
            'explanation' => implode("\n", $explanation),
            'inline_points' => $inlinePoints,
            'points_per_choice' => false,
            'choice_selection_mode' => $choiceSelectionMode ?? (count($answers) > 1 ? 'multiple' : 'single'),
            'choice_points' => [],
            'choice_label' => $choiceLabel,
        ];
    }

    private function normalizePoints(string $value): string
    {
        return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
    }
}
