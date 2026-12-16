<?php

use App\Support\Quiz\QuizTextFormatter;

it('hangs continuation lines under the text after supported list markers', function () {
    $html = (string) QuizTextFormatter::render("- first item\ncontinuation\n\n• second item\nnext line\n1. numbered item\nnumber continuation");

    expect(substr_count($html, 'quiz-hanging-list-item'))->toBe(3)
        ->and($html)->toContain('first item'."\n".'continuation')
        ->and($html)->toContain('second item'."\n".'next line')
        ->and($html)->toContain('numbered item'."\n".'number continuation')
        ->and($html)->toContain('quiz-hanging-empty-line');
});

it('escapes quiz text and leaves unmarked text unchanged', function () {
    expect((string) QuizTextFormatter::render("<script>alert(1)</script>\nplain text"))
        ->toBe('&lt;script&gt;alert(1)&lt;/script&gt;'."\n".'plain text');
});
