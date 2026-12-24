<?php

use App\Support\Quiz\QuizTextImporter;

it('parses the legacy numbered format with a Pertanyaan marker and multiline explanation', function () {
    $text = <<<'QUIZ'
Nama kuis: Judul kuis
Deskripsi kuis: Deskripsi singkat
Waktu pengerjaan (menit): 30
Navigasi nomor soal: Ya

1. Bacalah teks berikut.
"Lina lives in a small house near the beach. Every morning she goes jogging with her dog."
Pertanyaan: Where does Lina live?
A. In a big city
B. Near the beach
C. In the mountains
D. In a bakery
E. At school
Jawaban: B
Pembahasan: Kalimat pertama menyebut "a small house near the beach".
Jadi jawabannya adalah B.
Pilihan lain tidak disebutkan dalam teks.

2. Soal berikutnya...
QUIZ;

    $importer = new QuizTextImporter;
    $quiz = $importer->parseQuizText($text);

    expect($quiz['title'])->toBe('Judul kuis')
        ->and($quiz['description'])->toBe('Deskripsi singkat')
        ->and($quiz['duration_minutes'])->toBe(30)
        ->and($quiz['question_number_navigation'])->toBeTrue()
        ->and($quiz['questions'])->toHaveCount(1)
        ->and($quiz['questions'][0]['prompt'])->toBe("Bacalah teks berikut.\n\"Lina lives in a small house near the beach. Every morning she goes jogging with her dog.\"\nWhere does Lina live?")
        ->and($quiz['questions'][0]['choices'])->toBe([
            'A' => 'In a big city',
            'B' => 'Near the beach',
            'C' => 'In the mountains',
            'D' => 'In a bakery',
            'E' => 'At school',
        ])
        ->and($quiz['questions'][0]['answers'])->toBe(['B'])
        ->and($quiz['questions'][0]['explanation'])->toContain("Jadi jawabannya adalah B.\nPilihan lain tidak disebutkan dalam teks.")
        ->and($importer->parseQuestions($text))->toHaveCount(1);
});
