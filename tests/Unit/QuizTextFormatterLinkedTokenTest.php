<?php

use App\Support\Quiz\QuizTextFormatter;

it('keeps linked answer labels highlighted inside a hanging list item', function () {
    $html = (string) QuizTextFormatter::render("- Pilihan @jawaban benar\nlanjutan", 'B');

    expect($html)->toContain('quiz-hanging-list-item')
        ->toContain('Pilihan <span class="font-semibold user-text-color-control">B</span> benar'."\n".'lanjutan');
});
