<?php

namespace App\Support\Quiz;

class CategorizedQuizSerializer
{
    /** @return array<string, mixed> */
    public static function blankQuestion(int $number): array
    {
        return [
            'number' => $number,
            'prompt' => '',
            'choices' => ['1' => '', '2' => '', '3' => '', '4' => ''],
            'answers' => [],
            'points' => '1',
            'choice_points' => [],
            'points_per_choice' => false,
            'choice_selection_mode' => 'single',
            'choice_label' => 'inherit',
            'explanation' => '',
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $questions
     * @return array{settings: array<string, mixed>, categories: array<int, array<string, mixed>>}
     */
    public static function fromLegacy(array $questions, int $durationMinutes, bool $questionNumberNavigation): array
    {
        $converted = [];
        foreach ($questions as $index => $question) {
            $choices = [];
            $choiceMap = [];
            foreach ($question['choices'] as $letter => $choice) {
                $id = (string) (count($choices) + 1);
                $choices[$id] = $choice;
                $choiceMap[$letter] = $id;
            }
            $converted[] = [
                'number' => $index + 1,
                'prompt' => $question['prompt'],
                'choices' => $choices,
                'answers' => array_values(array_map(static fn (string $answer): string => $choiceMap[$answer], $question['answers'])),
                'explanation' => $question['explanation'] ?? '',
                'points' => '1',
                'choice_points' => [],
                'points_per_choice' => false,
                'choice_selection_mode' => 'single',
                'choice_label' => 'inherit',
            ];
        }

        return [
            'settings' => [
                'categorized' => true,
                'question_number_navigation' => $questionNumberNavigation,
                'randomize_questions' => false,
                'randomize_choices' => false,
                'choice_label' => 'ABC',
                'same_choice_label' => true,
                'custom_category_duration' => true,
                'same_category_duration' => true,
                'immediate_correction' => false,
                'final_correction' => false,
            ],
            'categories' => [[
                'name' => 'Umum',
                'duration_minutes' => $durationMinutes,
                'show_count' => count($converted),
                'points_mode' => 'fixed',
                'points_value' => '1',
                'choice_label' => 'inherit',
                'questions' => $converted,
            ]],
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  array<int, array<string, mixed>>  $categories
     */
    public static function toText(string $title, string $description, int $durationMinutes, array $settings, array $categories): string
    {
        $lines = [
            'Nama kuis: '.$title,
            'Deskripsi kuis: '.$description,
            'Waktu pengerjaan (menit): '.$durationMinutes,
            'Acak soal: '.(($settings['randomize_questions'] ?? false) ? 'Ya' : 'Tidak'),
            'Acak pilihan: '.(($settings['randomize_choices'] ?? false) ? 'Ya' : 'Tidak'),
            'Label pilihan: '.($settings['choice_label'] ?? 'ABC'),
            'Samakan label pilihan: '.(($settings['same_choice_label'] ?? true) ? 'Ya' : 'Tidak'),
            'Koreksi langsung: '.(($settings['immediate_correction'] ?? false) ? 'Ya' : 'Tidak'),
            'Koreksi akhir: '.(($settings['final_correction'] ?? false) ? 'Ya' : 'Tidak'),
            'Navigasi nomor soal: '.(($settings['question_number_navigation'] ?? false) ? 'Ya' : 'Tidak'),
            'Tampil: '.implode(';', array_map(static function (array $category): string {
                $showCount = $category['show_count'] ?? null;

                return (string) ($showCount === null || $showCount === '' ? count($category['questions']) : $showCount);
            }, $categories)),
            'Nilai: '.implode(';', array_map(static fn (array $category): string => $category['points_mode'] === 'set' ? 'set' : (string) $category['points_value'], $categories)),
            '',
        ];
        if ($settings['custom_category_duration'] ?? false) {
            array_splice($lines, -1, 0, ['Waktu kategori: '.implode(';', array_map(static fn (array $category): string => (string) $category['duration_minutes'], $categories))]);
            array_splice($lines, -1, 0, ['Samakan durasi: '.(($settings['same_category_duration'] ?? false) ? 'Ya' : 'Tidak')]);
        }

        foreach ($categories as $category) {
            $lines[] = 'Kategori: '.$category['name'];
            if (($category['choice_label'] ?? 'inherit') !== 'inherit') {
                $lines[] = 'Label pilihan kategori: '.$category['choice_label'];
            }
            foreach ($category['questions'] as $questionIndex => $question) {
                $promptLines = explode("\n", (string) ($question['prompt'] ?? ''));
                if (count($promptLines) === 1) {
                    $lines[] = ($questionIndex + 1).'.';
                    $questionPrompt = $promptLines[0];
                } else {
                    $questionPrompt = array_pop($promptLines);
                    $lines[] = ($questionIndex + 1).'. '.array_shift($promptLines);
                    foreach ($promptLines as $promptLine) {
                        $lines[] = $promptLine;
                    }
                }
                $lines[] = 'Pertanyaan: '.$questionPrompt;
                if ($category['points_mode'] === 'set') {
                    if (($question['points_per_choice'] ?? false) || ($question['choice_points'] ?? []) !== []) {
                        $lines[] = 'Nilai: '.implode(';', array_map(static fn (int|string $choiceId): string => $choiceId.'='.($question['choice_points'][$choiceId] ?? ''), array_keys($question['choices'])));
                        $lines[] = 'Mode jawaban: '.(($question['choice_selection_mode'] ?? 'single') === 'multiple' ? 'multi' : 'satu');
                    } else {
                        $lines[] = 'Nilai: '.($question['points'] ?? '1');
                    }
                }
                if (($question['choice_label'] ?? 'inherit') !== 'inherit') {
                    $lines[] = 'Label pilihan soal: '.$question['choice_label'];
                }
                foreach ($question['choices'] as $choiceId => $choice) {
                    $choiceLines = explode("\n", (string) $choice);
                    $lines[] = 'Pilihan '.$choiceId.'. '.array_shift($choiceLines);
                    array_push($lines, ...$choiceLines);
                }
                if (! (($category['points_mode'] === 'set') && ($question['points_per_choice'] ?? false))) {
                    $lines[] = 'Jawaban: '.implode(',', $question['answers'] ?? []);
                }
                $explanation = (string) ($question['explanation'] ?? '');
                if ($explanation !== '') {
                    $explanationLines = explode("\n", $explanation);
                    $lines[] = 'Pembahasan: '.array_shift($explanationLines);
                    array_push($lines, ...$explanationLines);
                }
                $lines[] = '';
            }
        }

        return implode("\n", $lines);
    }
}
