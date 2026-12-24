<?php

use App\Support\Quiz\QuizTextParser;

it('parses categorized quizzes, multiline content, varied choices, rules, and multiple answers', function () {
    $text = <<<'QUIZ'
Nama kuis : Simulasi SKD
Deskripsi kuis: Latihan TWK, TIU, TKP
Waktu pengerjaan (menit): 100
Acak soal: YA
Acak pilihan: true
Label pilihan: abc
Koreksi langsung: aktif
Koreksi akhir: 1
Navigasi nomor soal: Ya
Tampil: TWK=1; TIU=0; TKP=1
Nilai: TWK=5; TIU=5; TKP=set

Kategori: TWK
1. Bacalah teks berikut.
Teks baris kedua.

Pertanyaan: Apa jawabannya?
Pilihan 1. Jawaban pertama
lanjutan pilihan pertama
Pilihan 2. Jawaban kedua
Pilihan 3. Jawaban ketiga
Jawaban: 1,3
Pembahasan: Baris awal.
Baris berikutnya.

Kategori: TIU
1. Konteks
Pertanyaan: Soal yang tidak diambil?
Pilihan 1. A
Pilihan 2. B
Jawaban: 1

Kategori: TKP
1. Bacalah
Pertanyaan: Berapa nilainya?
Nilai: 2.5
Pilihan 1. Satu
Pilihan 2. Dua
Pilihan 3. Tiga
Jawaban: 2
Pembahasan: Hasil.
QUIZ;

    $quiz = (new QuizTextParser)->parseCategorized($text);

    expect($quiz['title'])->toBe('Simulasi SKD')
        ->and($quiz['settings'])->toMatchArray([
            'randomize_questions' => true,
            'randomize_choices' => true,
            'choice_label' => 'abc',
            'immediate_correction' => true,
            'final_correction' => true,
            'question_number_navigation' => true,
        ])
        ->and($quiz['categories'])->toHaveCount(3)
        ->and($quiz['categories'][0]['questions'][0]['prompt'])->toBe("Bacalah teks berikut.\nTeks baris kedua.\n\nApa jawabannya?")
        ->and($quiz['categories'][0]['questions'][0]['choices']['1'])->toBe("Jawaban pertama\nlanjutan pilihan pertama")
        ->and($quiz['categories'][0]['questions'][0]['answers'])->toBe(['1', '3'])
        ->and($quiz['categories'][0]['questions'][0]['points'])->toBe('5')
        ->and($quiz['categories'][0]['show_count'])->toBe(1)
        ->and($quiz['categories'][1]['show_count'])->toBe(0)
        ->and($quiz['categories'][2]['questions'][0]['points'])->toBe('2.5')
        ->and($quiz['categories'][2]['points_mode'])->toBe('set')
        ->and($quiz['categories'][2]['questions'][0]['explanation'])->toBe('Hasil.');
});

it('parses multiline description, context, question, choice, and explanation at their field boundaries', function () {
    $text = <<<'QUIZ'
Nama kuis: Kuis multiline
Deskripsi kuis: Deskripsi baris pertama.
Deskripsi baris kedua.
Waktu pengerjaan (menit): 15
Kategori: Satu
1. Bacaan baris pertama.
Bacaan baris kedua.
Pertanyaan: Pertanyaan baris pertama?
Pertanyaan baris kedua?
Nilai: 2
Label pilihan soal: 123
Pilihan 1. Pilihan satu baris pertama
Pilihan satu baris kedua
Pilihan 2. Pilihan dua
Jawaban: 1
Pembahasan: Pembahasan baris pertama.
Pembahasan baris kedua.

Teks setelah pembahasan tidak termasuk soal.

2. Konteks kedua.
Pertanyaan: Pertanyaan kedua?
Pilihan 1. Benar
Pilihan 2. Salah
Jawaban: 1
Kategori: Dua
1. Konteks kategori kedua.
Pertanyaan: Soal kategori kedua?
Pilihan 1. Ya
Pilihan 2. Tidak
Jawaban: 1
QUIZ;

    $quiz = (new QuizTextParser)->parseCategorized($text);

    expect($quiz['description'])->toBe("Deskripsi baris pertama.\nDeskripsi baris kedua.")
        ->and($quiz['duration_minutes'])->toBe(15)
        ->and($quiz['categories'][0]['questions'])->toHaveCount(2)
        ->and($quiz['categories'][0]['questions'][0]['prompt'])->toBe("Bacaan baris pertama.\nBacaan baris kedua.\nPertanyaan baris pertama?\nPertanyaan baris kedua?")
        ->and($quiz['categories'][0]['questions'][0]['choices']['1'])->toBe("Pilihan satu baris pertama\nPilihan satu baris kedua")
        ->and($quiz['categories'][0]['questions'][0]['explanation'])->toBe("Pembahasan baris pertama.\nPembahasan baris kedua.\n")
        ->and($quiz['categories'][1]['questions'])->toHaveCount(1);
});

it('parses inherited, category-level, and question-level choice label settings', function () {
    $text = <<<'QUIZ'
Nama kuis: Label bertingkat
Label pilihan: ABC
Samakan label pilihan: Tidak
Kategori: TWK
Label pilihan kategori: 123
1. Bacaan singkat.
Pertanyaan: Label apa?
Label pilihan soal: abc
Pilihan 1. Satu
Pilihan 2. Dua
Jawaban: 1
Kategori: TIU
1.
Pertanyaan: Ikuti label global?
Pilihan 1. A
Pilihan 2. B
Jawaban: 2
QUIZ;

    $quiz = (new QuizTextParser)->parseCategorized($text);

    expect($quiz['settings']['choice_label'])->toBe('ABC')
        ->and($quiz['settings']['same_choice_label'])->toBeFalse()
        ->and($quiz['categories'][0]['choice_label'])->toBe('123')
        ->and($quiz['categories'][0]['questions'][0]['choice_label'])->toBe('abc')
        ->and($quiz['categories'][1]['choice_label'])->toBe('inherit')
        ->and($quiz['categories'][1]['questions'][0]['choice_label'])->toBe('inherit');
});

it('parses custom durations for each category', function () {
    $text = <<<'QUIZ'
Nama kuis: Durasi kategori
Waktu pengerjaan (menit): 60
Samakan durasi: Tidak
Waktu kategori: 40;20
Kategori: TWK
1.
Pertanyaan: Soal TWK?
Pilihan 1. Benar
Jawaban: 1
Kategori: TIU
1.
Pertanyaan: Soal TIU?
Pilihan 1. Benar
Jawaban: 1
QUIZ;

    $quiz = (new QuizTextParser)->parseCategorized($text);

    expect($quiz['settings']['custom_category_duration'])->toBeTrue()
        ->and($quiz['settings']['same_category_duration'])->toBeFalse()
        ->and(array_column($quiz['categories'], 'duration_minutes'))->toBe([40, 20]);
});

it('keeps the overall duration unchanged when all categories share it', function () {
    $text = <<<'QUIZ'
Nama kuis: Durasi sama
Waktu pengerjaan (menit): 30
Samakan durasi: Ya
Waktu kategori: 30;30
Kategori: TWK
1.
Pertanyaan: TWK?
Pilihan 1. Benar
Jawaban: 1
Kategori: TIU
1.
Pertanyaan: TIU?
Pilihan 1. Benar
Jawaban: 1
QUIZ;

    $quiz = (new QuizTextParser)->parseCategorized($text);

    expect($quiz['duration_minutes'])->toBe(30)
        ->and($quiz['settings']['same_category_duration'])->toBeTrue()
        ->and(array_column($quiz['categories'], 'duration_minutes'))->toBe([30, 30]);
});

it('defaults omitted settings and point rules while keeping every bank category', function () {
    $text = <<<'QUIZ'
Nama kuis: Kuis dasar
Kategori: Pertama
1. Satu
Pertanyaan: Pertanyaan pertama?
Pilihan 1. A
Jawaban: 1
Kategori: Kedua
1. Dua
Pertanyaan: Pertanyaan kedua?
Pilihan 1. B
Jawaban: 1
QUIZ;

    $quiz = (new QuizTextParser)->parseCategorized($text);

    expect($quiz['settings'])->toMatchArray([
        'randomize_questions' => false,
        'randomize_choices' => false,
        'choice_label' => 'ABC',
        'immediate_correction' => false,
        'final_correction' => false,
    ])
        ->and($quiz['categories'][0]['show_count'])->toBeNull()
        ->and($quiz['categories'][1]['show_count'])->toBeNull()
        ->and($quiz['categories'][0]['questions'][0]['points'])->toBe('1')
        ->and($quiz['categories'][1]['questions'][0]['points'])->toBe('1');
});

it('uses fewer positional Tampil and Nilai entries for the initial categories only', function () {
    $text = <<<'QUIZ'
Nama kuis: Kuis parsial
Tampil: 1
Nilai: 3
Kategori: Satu
1. Konteks
Pertanyaan: Pertanyaan satu?
Pilihan 1. A
Jawaban: 1
Kategori: Dua
1. Konteks
Pertanyaan: Pertanyaan dua?
Pilihan 1. B
Jawaban: 1
Kategori: Tiga
1. Konteks
Pertanyaan: Pertanyaan tiga?
Pilihan 1. C
Jawaban: 1
QUIZ;

    $quiz = (new QuizTextParser)->parseCategorized($text);

    expect($quiz['categories'])->toHaveCount(3)
        ->and($quiz['categories'][0]['show_count'])->toBe(1)
        ->and($quiz['categories'][1]['show_count'])->toBe(0)
        ->and($quiz['categories'][2]['show_count'])->toBe(0)
        ->and($quiz['categories'][0]['questions'][0]['points'])->toBe('3')
        ->and($quiz['categories'][1]['questions'][0]['points'])->toBe('1')
        ->and($quiz['categories'][2]['questions'][0]['points'])->toBe('1');
});

it('does not treat numbered explanation lines as new quiz questions', function () {
    $text = <<<'QUIZ'
Nama kuis: Tes Simulasi SKD
Acak soal: Ya
Acak pilihan: Ya
Tampil: 3;3;3
Nilai: 5;5;set
Kategori: TWK
1. Sila ketiga Pancasila adalah...
Pertanyaan: Apa bunyi sila ketiga Pancasila?
Pilihan 1. Ketuhanan Yang Maha Esa
Pilihan 2. Persatuan Indonesia
Pilihan 3. Keadilan sosial bagi seluruh rakyat Indonesia
Pilihan 4. Kemanusiaan yang adil dan beradab
Pilihan 5. Kerakyatan yang dipimpin oleh hikmat kebijaksanaan
Jawaban: 2
Pembahasan: Urutan Pancasila:
1. Ketuhanan Yang Maha Esa
2. Kemanusiaan yang adil dan beradab
3. Persatuan Indonesia
Jadi jawabannya adalah Persatuan Indonesia.

2. Bacalah teks berikut.
"Proklamasi kemerdekaan Indonesia dibacakan oleh Soekarno.
Teks proklamasi ditulis dengan singkat dan padat.
Peristiwa ini terjadi di Jakarta."
Pertanyaan: Kapan proklamasi kemerdekaan Indonesia dibacakan?
Pilihan 1. 17 Agustus 1944
Pilihan 2. 17 Agustus 1945
Pilihan 3. 1 Juni 1945
Pilihan 4. 28 Oktober 1928
Jawaban: 2
Pembahasan: Proklamasi dibacakan pada 17 Agustus 1945.
Tanggal 1 Juni 1945 adalah hari lahir Pancasila.
Tanggal 28 Oktober 1928 adalah Sumpah Pemuda.

3. Pilih dua lembaga negara.
Pertanyaan: Manakah yang termasuk lembaga negara? (pilih 2)
Pilihan 1. Mahkamah Konstitusi
Pilihan 2. Partai politik
Pilihan 3. Dewan Perwakilan Rakyat
Pilihan 4. Organisasi masyarakat
Pilihan 5. Perusahaan swasta
Jawaban: 1,3
Pembahasan: Mahkamah Konstitusi dan DPR adalah lembaga negara.
Partai politik, ormas, dan perusahaan swasta bukan lembaga negara.
4. Lambang negara Indonesia adalah...
Pertanyaan: Apa nama lambang negara Indonesia?
Pilihan 1. Garuda Pancasila
Pilihan 2. Merah Putih
Pilihan 3. Bhinneka Tunggal Ika
Pilihan 4. Indonesia Raya
Jawaban: 1
Kategori: TIU
1. Hitung.
Pertanyaan: Berapa 12 + 30?
Pilihan 1. 42
Pilihan 2. 30
Jawaban: 1
2. Deret.
Pertanyaan: Angka berikutnya?
Pilihan 1. 32
Pilihan 2. 24
Jawaban: 1
3. Premis.
Pertanyaan: Kesimpulan?
Pilihan 1. Benar
Pilihan 2. Salah
Jawaban: 1
4. Persentase.
Pertanyaan: Berapa 20% dari 150?
Pilihan 1. 30
Pilihan 2. 20
Jawaban: 1
Kategori: TKP
1. Situasi satu.
Pertanyaan: Apa sikap Anda?
Nilai: 5
Pilihan 1. Membantu
Pilihan 2. Mengabaikan
Jawaban: 1
2. Situasi dua.
Pertanyaan: Apa sikap Anda?
Nilai: 3
Pilihan 1. Diam
Pilihan 2. Bicara baik-baik
Jawaban: 2
3. Situasi tiga.
Pertanyaan: Apa sikap Anda?
Nilai: 2
Pilihan 1. Marah
Pilihan 2. Menerima kritik
Jawaban: 2
4. Situasi empat.
Pertanyaan: Apa sikap Anda?
Nilai: 4
Pilihan 1. Menolak
Pilihan 2. Belajar
Jawaban: 2
Kategori: TAMBAHAN
1. Tidak masuk attempt.
Pertanyaan: Muncul?
Pilihan 1. Tidak
Pilihan 2. Ya
Jawaban: 1
QUIZ;

    $quiz = (new QuizTextParser)->parseCategorized($text);

    expect($quiz['categories'])->toHaveCount(4)
        ->and($quiz['categories'][0]['questions'])->toHaveCount(4)
        ->and($quiz['categories'][0]['questions'][0]['explanation'])->toBe("Urutan Pancasila:\n1. Ketuhanan Yang Maha Esa\n2. Kemanusiaan yang adil dan beradab\n3. Persatuan Indonesia\nJadi jawabannya adalah Persatuan Indonesia.\n")
        ->and($quiz['categories'][0]['questions'][1]['prompt'])->toBe("Bacalah teks berikut.\n\"Proklamasi kemerdekaan Indonesia dibacakan oleh Soekarno.\nTeks proklamasi ditulis dengan singkat dan padat.\nPeristiwa ini terjadi di Jakarta.\"\nKapan proklamasi kemerdekaan Indonesia dibacakan?")
        ->and($quiz['categories'][0]['questions'][1]['explanation'])->toBe("Proklamasi dibacakan pada 17 Agustus 1945.\nTanggal 1 Juni 1945 adalah hari lahir Pancasila.\nTanggal 28 Oktober 1928 adalah Sumpah Pemuda.\n")
        ->and($quiz['categories'][0]['questions'][2]['answers'])->toBe(['1', '3'])
        ->and($quiz['categories'][2]['questions'][1]['points'])->toBe('3')
        ->and($quiz['categories'][3]['show_count'])->toBe(0)
        ->and(array_sum(array_column($quiz['categories'], 'show_count')))->toBe(9);
});

it('parses the supplied full SKD sample without corrupting extracted question text', function () {
    $text = file_get_contents(__DIR__.'/../Fixtures/categorized-quiz-simulasi-skd.txt');
    expect($text)->toBeString();

    $quiz = (new QuizTextParser)->parseCategorized($text);
    $categories = $quiz['categories'];

    expect($quiz['title'])->toBe('Tes Simulasi SKD')
        ->and($categories)->toHaveCount(4)
        ->and(array_map(static fn (array $category): int => count($category['questions']), $categories))->toBe([4, 4, 4, 1])
        ->and(array_column($categories, 'show_count'))->toBe([3, 3, 3, 0])
        ->and($categories[0]['questions'][0]['explanation'])->toBe("Urutan Pancasila:\n1. Ketuhanan Yang Maha Esa\n2. Kemanusiaan yang adil dan beradab\n3. Persatuan Indonesia\nJadi jawabannya adalah Persatuan Indonesia.\n")
        ->and($categories[0]['questions'][1]['prompt'])->toBe("Bacalah teks berikut.\n\"Proklamasi kemerdekaan Indonesia dibacakan oleh Soekarno.\nTeks proklamasi ditulis dengan singkat dan padat.\nPeristiwa ini terjadi di Jakarta.\"\nKapan proklamasi kemerdekaan Indonesia dibacakan?")
        ->and($categories[0]['questions'][1]['explanation'])->toBe("Proklamasi dibacakan pada 17 Agustus 1945.\nTanggal 1 Juni 1945 adalah hari lahir Pancasila.\nTanggal 28 Oktober 1928 adalah Sumpah Pemuda.\n")
        ->and($categories[0]['questions'][2]['answers'])->toBe(['1', '3'])
        ->and(array_column($categories[2]['questions'], 'points'))->toBe(['5', '3', '2', '4'])
        ->and(array_sum(array_column($categories, 'show_count')))->toBe(9);
});

it('warns when fixed category points override inline points', function () {
    $text = <<<'QUIZ'
Nama kuis: Kuis poin
Nilai: 3
Kategori: TWK
1. Konteks
Pertanyaan: Pertanyaan?
Nilai: 9
Pilihan 1. A
Jawaban: 1
QUIZ;

    $quiz = (new QuizTextParser)->parseCategorized($text);

    expect($quiz['categories'][0]['questions'][0]['points'])->toBe('3')
        ->and($quiz['warnings'])->toHaveCount(1)
        ->and($quiz['warnings'][0])->toContain('TWK', 'soal 1');
});

it('rejects invalid settings, missing set-points, empty questions, and wrong answer IDs', function (string $body, string $error) {
    expect(fn () => (new QuizTextParser)->parseCategorized("Nama kuis: Tes\n{$body}"))
        ->toThrow(InvalidArgumentException::class, $error);
})->with([
    ["Acak soal: mungkin\nKategori: A\n", 'Acak soal'],
    ["Kategori: A\n1. Teks\nPertanyaan: Soal?\nPilihan 1. A\nJawaban: 2\n", 'pilihan yang tidak ada'],
    ["Nilai: set\nKategori: A\n1. Teks\nPertanyaan: Soal?\nPilihan 1. A\nJawaban: 1\n", 'Nilai: wajib diisi'],
    ["Kategori: A\n1. Teks\nPilihan 1. A\nJawaban: 1\n", 'Pertanyaan wajib'],
    ["Kategori: A\n1. Teks\nPertanyaan: Soal?\nJawaban: 1\n", 'minimal satu Pilihan'],
]);

it('rejects Tampil and Nilai entries that do not match categories', function (string $setting, string $error) {
    $body = "{$setting}\nKategori: A\n1. Teks\nPertanyaan: Soal?\nPilihan 1. A\nJawaban: 1\n";

    expect(fn () => (new QuizTextParser)->parseCategorized("Nama kuis: Tes\n{$body}"))
        ->toThrow(InvalidArgumentException::class, $error);
})->with([
    ['Tampil: 1;2', 'melebihi jumlah blok'],
    ['Tampil: Z=1', 'tidak ditemukan'],
    ['Nilai: 1;2', 'melebihi jumlah blok'],
    ['Nilai: Z=2', 'tidak ditemukan'],
]);

it('rejects category show counts larger than the bank and invalid labels', function (string $header, string $error) {
    $text = "Nama kuis: Tes\n{$header}\nKategori: A\n1. Teks\nPertanyaan: Soal?\nPilihan 1. A\nJawaban: 1\n";

    expect(fn () => (new QuizTextParser)->parseCategorized($text))
        ->toThrow(InvalidArgumentException::class, $error);
})->with([
    ['Tampil: 2', 'melebihi bank soal'],
    ['Label pilihan: XYZ', 'Label pilihan'],
    ['Nilai: 5;abc', "nilai 'abc' tidak valid"],
]);

it('rejects a Tampil setting that leaves an attempt without questions', function () {
    $text = "Nama kuis: Tes\nTampil: 0\nKategori: A\n1. Teks\nPertanyaan: Soal?\nPilihan 1. A\nJawaban: 1\n";

    expect(fn () => (new QuizTextParser)->parseCategorized($text))
        ->toThrow(InvalidArgumentException::class, 'setidaknya satu soal');
});

it('preserves blank lines at the end of multiline option and explanation text', function () {
    $text = <<<'QUIZ'
Nama kuis: Tes
Kategori: A
1. Teks
Pertanyaan: Soal?
Pilihan 1. Jawaban

Jawaban: 1
Pembahasan: Penjelasan

QUIZ;

    $question = (new QuizTextParser)->parseCategorized($text)['categories'][0]['questions'][0];

    expect($question['choices']['1'])->toBe("Jawaban\n")
        ->and($question['explanation'])->toBe("Penjelasan\n");
});

it('rejects an included empty category and invalid per-question point values', function (string $categoryBody, string $error) {
    $text = "Nama kuis: Tes\n{$categoryBody}";

    expect(fn () => (new QuizTextParser)->parseCategorized($text))
        ->toThrow(InvalidArgumentException::class, $error);
})->with([
    ["Tampil: 1\nKategori: Kosong\n", 'tidak memiliki soal'],
    ["Kategori: A\n1. Teks\nPertanyaan: Soal?\nNilai: dua\nPilihan 1. A\nJawaban: 1\n", 'Nilai: harus angka'],
]);
