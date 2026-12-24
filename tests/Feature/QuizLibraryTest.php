<?php

use App\Livewire\Quiz\Quiz as QuizLibrary;
use App\Livewire\Quiz\QuizRoomPage;
use App\Livewire\Quiz\QuizRooms;
use App\Livewire\Quiz\QuizTeamGame;
use App\Livewire\Quiz\QuizTeams;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizTeam;
use App\Models\User;
use App\Support\Quiz\QuizTextParser;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('registers Quiz pages under their established Livewire names', function () {
    foreach ([
        QuizLibrary::class => 'quiz',
        QuizRooms::class => 'quiz-rooms',
        QuizRoomPage::class => 'quiz-room-page',
        QuizTeams::class => 'quiz-teams',
        QuizTeamGame::class => 'quiz-team-game',
    ] as $component => $name) {
        expect(app('livewire.finder')->normalizeName($component))->toBe($name);
    }
});

it('toggles the quiz text and manual import panels', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(QuizLibrary::class)
        ->call('toggleImportPanel', 'text')
        ->assertSet('activeImportPanel', 'text')
        ->call('toggleImportPanel', 'manual')
        ->assertSet('activeImportPanel', 'manual')
        ->call('toggleImportPanel', 'manual')
        ->assertSet('activeImportPanel', '')
        ->call('startTextImport')
        ->assertSee('text-sm text-dark user-text-color-control', false)
        ->assertSee('data-quiz-token-menu="quiz-pasted-text"', false)
        ->assertSee('data-quiz-token-input', false)
        ->assertSee(__('ui.quiz_paste_text_hint'))
        ->assertSee('PROMPT UNTUK AI', false)
        ->assertSee('Gunakan @jawaban untuk menyebut label yang benar.')
        ->assertSee(__('ui.quiz_ai_image_placeholder_rule'))
        ->assertSee('Acak soal: Ya', false)
        ->assertSee('Tampil: 2;1;1', false)
        ->assertSee('Nilai: 5;5;set', false)
        ->assertSee('Kategori: [Nama kategori 1]', false)
        ->assertSee('Kategori: [Nama kategori 2]', false)
        ->assertSee('Kategori: [Nama kategori 3]', false)
        ->assertDontSee('Kategori: TWK', false)
        ->assertDontSee('Kategori: TIU', false)
        ->assertDontSee('Kategori: TKP', false)
        ->assertSee('Jawaban: 1,3', false)
        ->assertSee(__('ui.quiz_copy_ai_template'))
        ->assertSee('navigator.clipboard?.writeText', false)
        ->assertSee('max-h-24', false)
        ->assertSee('overflow-auto whitespace-pre-wrap', false)
        ->assertSee(__('ui.quiz_paste_text_placeholder'))
        ->assertDontSee('Isi judul, deskripsi, dan waktu kuis di atas.');
});

it('offers explanation token suggestions in both manual quiz editors', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(QuizLibrary::class)
        ->call('newQuiz')
        ->assertSee('data-quiz-token-input', false)
        ->assertSee('wire:ignore data-quiz-token-menu="quiz-question-0-explanation"', false)
        ->assertSee(__('ui.quiz_token_answer'))
        ->call('newCategorizedQuiz')
        ->assertSee('data-quiz-token-input', false)
        ->assertSee('wire:ignore data-quiz-token-menu="quiz-category-0-question-0-explanation"', false)
        ->assertSee(__('ui.quiz_token_suggestion_label'));
});

it('previews explanation answer tokens using the current correct choice labels', function () {
    $user = User::factory()->create();

    $component = Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('newQuiz')
        ->set('questions.0.answers', ['B'])
        ->set('questions.0.explanation', 'Pilihan @jawaban adalah kunci.')
        ->assertSee(__('ui.quiz_explanation_preview'))
        ->assertSee('whitespace-pre-wrap break-words text-sm leading-relaxed', false)
        ->assertSee('Pilihan ')
        ->assertSee('<span class="font-semibold user-text-color-control">B</span>', false)
        ->assertSee('adalah kunci.')
        ->assertDontSee('Pilihan @jawaban adalah kunci.');

    $component->call('newCategorizedQuiz')
        ->set('advancedCategories.0.questions.0.answers', ['2'])
        ->set('advancedCategories.0.questions.0.explanation', 'Pilihan @jawaban adalah kunci.')
        ->assertSee(__('ui.quiz_explanation_preview'))
        ->assertSee('whitespace-pre-wrap break-words text-sm leading-relaxed', false)
        ->assertSee('Pilihan ')
        ->assertSee('<span class="font-semibold user-text-color-control">B</span>', false)
        ->assertSee('adalah kunci.')
        ->assertDontSee('Pilihan @jawaban adalah kunci.');

    $component->set('advancedCategories.0.questions.0.answers', [])
        ->assertSee('Pilihan @jawaban adalah kunci.')
        ->assertDontSee('<span class="font-semibold user-text-color-control">@jawaban</span>', false);
});

it('preserves question line breaks and styles correct and wrong answers in review and history', function () {
    $user = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => 'Kuis multiline',
        'settings' => [
            'categorized' => true,
            'final_correction' => true,
            'immediate_correction' => true,
            'randomize_questions' => false,
            'randomize_choices' => false,
            'choice_label' => 'ABC',
            'same_choice_label' => true,
        ],
        'questions' => [],
        'categories' => [['name' => 'Umum', 'show_count' => null]],
        'question_bank' => [[
            'name' => 'Umum',
            'show_count' => null,
            'duration_minutes' => 30,
            'choice_label' => 'inherit',
            'points_mode' => 'fixed',
            'points_value' => '1',
            'questions' => [[
                'number' => 1,
                'prompt' => "Banyak orang menulis prompt singkat.\nUnsur apa yang sebaiknya ada?",
                'choices' => ['1' => "Konteks awal\nKonteks lanjutan", '2' => 'Pilihan lain'],
                'answers' => ['1'],
                'points' => '1',
                'choice_label' => 'inherit',
                'explanation' => "Pilihan @jawaban memuat unsur yang benar.\nPembahasan baris kedua.",
            ], [
                'number' => 2,
                'prompt' => 'Pertanyaan kedua?',
                'choices' => ['1' => 'Opsi salah', '2' => 'Opsi benar'],
                'answers' => ['2'],
                'points' => '1',
                'choice_label' => 'inherit',
                'explanation' => 'Pembahasan soal kedua.',
            ]],
        ]],
    ]);

    $component = Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->set('selectedAnswer', '1')
        ->call('submitAnswer');

    $immediateHtml = $component->html();
    expect(str_contains($immediateHtml, "Pilihan A memuat unsur yang benar.\nPembahasan baris kedua."))->toBeTrue()
        ->and(str_contains($immediateHtml, '@jawaban'))->toBeFalse();

    $component
        ->call('nextQuestion')
        ->set('selectedAnswer', '1')
        ->call('submitAnswer')
        ->call('nextQuestion');

    $html = $component->html();
    expect(preg_match('/<p class="whitespace-pre-wrap text-sm font-medium">Banyak orang menulis prompt singkat\.\nUnsur apa yang sebaiknya ada\?<\/p>/', $html))->toBe(1)
        ->and(preg_match('/<li class="whitespace-pre-wrap">A\. Konteks awal\nKonteks lanjutan<\/li>/', $html))->toBe(1)
        ->and(preg_match('/<p class="whitespace-pre-wrap rounded-lg bg-light\/60 p-2 text-sm">Pilihan A memuat unsur yang benar\.\nPembahasan baris kedua\.<\/p>/', $html))->toBe(1)
        ->and(str_contains($html, 'class="text-sm font-semibold user-text-color-control"'))->toBeTrue()
        ->and(str_contains($html, 'class="text-sm font-semibold text-red-700"'))->toBeTrue()
        ->and(str_contains($html, '@jawaban'))->toBeFalse();

    $attemptId = QuizAttempt::query()->where('quiz_id', $quiz->id)->where('user_id', $user->id)->firstOrFail()->id;
    $historyHtml = $component->call('showQuizHistory', $quiz->id)
        ->call('showAttemptHistory', $attemptId)
        ->html();

    expect(str_contains($historyHtml, 'class="text-sm font-semibold user-text-color-control"'))->toBeTrue()
        ->and(str_contains($historyHtml, 'class="text-sm font-semibold text-red-700"'))->toBeTrue()
        ->and(str_contains($historyHtml, 'Pilihan A memuat unsur yang benar.'))->toBeTrue()
        ->and(str_contains($historyHtml, '@jawaban'))->toBeFalse();
});

it('shows the launch loader for the quiz page while keeping launch selection in More', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('more'))
        ->assertOk()
        ->assertSee('data-game-icon="quiz"', false)
        ->assertSee("searchParams.set('game_launch', '1')", false)
        ->assertSee("searchParams.set('game_icon', link.dataset.gameIcon)", false)
        ->assertSee("searchParams.set('game_loader_style', loaderStyle)", false)
        ->assertSee("this.launchCard.phase = 'exit'", false)
        ->assertSee("launchCard && launchCard.phase === 'exit'", false)
        ->assertSee('launchCard.icon === \'quiz\'', false);

    $this->get(route('quiz'))
        ->assertOk()
        ->assertSee('data-game-launch="false"', false)
        ->assertDontSee('id="game-loading-screen"', false);

    $this->get(route('quiz', ['game_launch' => '1', 'game_icon' => 'quiz', 'game_loader_style' => '2']))
        ->assertOk()
        ->assertSee('data-game-launch="true"', false)
        ->assertSee('appearance.gameLoaderAnimated !== true', false)
        ->assertSee('const hideImmediately = () =>', false)
        ->assertSee('id="game-loading-screen" class="game-loading-screen" style="display:flex"', false)
        ->assertSee('data-game-launch-content', false)
        ->assertSee('class="game-loading-launch-icon"', false)
        ->assertSee('game-launch-icon-tile', false)
        ->assertSee('games/audio/game-loader-sound-2.mp4', false)
        ->assertSee('games/audio/game-loader-sound-3.mp4', false)
        ->assertSee('audioSources[loaderStyle]', false)
        ->assertSee('game-loader-classic-hold', false)
        ->assertSee('updateProgress()', false)
        ->assertSee('window.requestAnimationFrame(updateProgress)', false)
        ->assertSee('game-launch-icon-tile', false)
        ->assertSee("const cycleDurationMs = { '1': 3200, '2': 1200, '3': 3000 }", false)
        ->assertSee('Math.floor(3000 / cycleDurationMs) * cycleDurationMs', false)
        ->assertSee('hideWhenReady()', false)
        ->assertDontSee('window.setTimeout(hide, 12000)', false)
        ->assertSee("dataset.gameLaunch !== 'true'", false)
        ->assertSee('class="game-loader-1-progress"', false);

    $this->get(route('quiz', ['game_launch' => '1', 'game_icon' => 'quiz', 'game_loader_style' => '1']))
        ->assertOk()
        ->assertSee('class="game-loading-launch-icon"', false)
        ->assertSee('data-game-loader-variant="1"', false);
});

it('lists quizzes from all users with pagination in the quiz library', function () {
    $owner = User::factory()->create();
    $viewer = User::factory()->create();

    foreach (range(1, 11) as $number) {
        Quiz::query()->create([
            'user_id' => $owner->id,
            'title' => 'Open quiz '.$number,
            'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
            'created_at' => now()->addSeconds($number),
            'updated_at' => now()->addSeconds($number),
        ]);
    }
    Quiz::query()->create([
        'user_id' => $viewer->id,
        'title' => 'My own quiz',
        'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
    ]);

    $component = Livewire::actingAs($viewer)
        ->test(QuizLibrary::class)
        ->assertSee('Lihat semua')
        ->assertDontSee('Open quiz');

    $component->call('showAllQuizzes')
        ->assertSee('Semua kuis')
        ->assertSee('Open quiz')
        ->assertSee('11')
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 10, 'total' => 12, 'items' => __('ui.quiz_pagination_items_quizzes')]))
        ->assertDontSee('Halaman ')
        ->call('nextPage', 'allPage')
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 12, 'total' => 12, 'items' => __('ui.quiz_pagination_items_quizzes')]))
        ->set('quizCreatorFilter', 'mine')
        ->assertSee('My own quiz')
        ->assertDontSee('Open quiz');
});

it('paginates popular quizzes three at a time independently', function () {
    $owner = User::factory()->create();
    $players = User::factory()->count(7)->create();

    foreach (range(1, 7) as $number) {
        $quiz = Quiz::query()->create([
            'user_id' => $owner->id,
            'title' => 'Kuis populer '.$number,
            'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
            'created_at' => now()->addSeconds($number),
            'updated_at' => now()->addSeconds($number),
        ]);
        foreach ($players->take($number) as $player) {
            DB::table('quiz_participants')->insert([
                'quiz_id' => $quiz->id,
                'user_id' => $player->id,
                'created_at' => now(),
            ]);
        }
    }

    $component = Livewire::actingAs($players->first())->test(QuizLibrary::class)
        ->assertSee('Kuis populer 7')
        ->assertSee('Kuis populer 6')
        ->assertSee('Kuis populer 5')
        ->assertDontSee('Kuis populer 4')
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 3, 'total' => 7, 'items' => __('ui.quiz_pagination_items_quizzes')]))
        ->assertSeeHtml('sticky bottom-[96px] z-20')
        ->assertSeeHtml('bg-pagination-surface')
        ->assertSeeHtml('wire:click="nextPopularPage"')
        ->assertSeeHtml('wire:target="nextPopularPage"');

    $component->call('nextPopularPage')
        ->assertSee('Kuis populer 4')
        ->assertSee('Kuis populer 3')
        ->assertSee('Kuis populer 2')
        ->assertDontSee('Kuis populer 5')
        ->assertDontSee('Kuis populer 1')
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 6, 'total' => 7, 'items' => __('ui.quiz_pagination_items_quizzes')]));

    $component->call('nextPopularPage')
        ->assertSee('Kuis populer 1')
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 7, 'total' => 7, 'items' => __('ui.quiz_pagination_items_quizzes')]))
        ->assertSet('paginators.popularPage', 3)
        ->call('nextPopularPage')
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 7, 'total' => 7, 'items' => __('ui.quiz_pagination_items_quizzes')]))
        ->assertSet('paginators.popularPage', 3)
        ->set('paginators.popularPage', 9)
        ->assertSet('paginators.popularPage', 3)
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 7, 'total' => 7, 'items' => __('ui.quiz_pagination_items_quizzes')]));
});

it('normalizes quiz library pagination URLs past the last page', function () {
    $owner = User::factory()->create();
    $viewer = User::factory()->create();

    foreach (range(1, 12) as $number) {
        Quiz::query()->create([
            'user_id' => $owner->id,
            'title' => 'Kuis nomor '.$number,
            'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
        ]);
    }

    $component = Livewire::actingAs($viewer)->test(QuizLibrary::class)
        ->set('paginators.ownPage', 99)
        ->assertSet('paginators.ownPage', 1);

    $component->call('showAllQuizzes')
        ->set('paginators.allPage', 99)
        ->assertSet('paginators.allPage', 2)
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 12, 'total' => 12, 'items' => __('ui.quiz_pagination_items_quizzes')]));

    $component->set('quizSearch', 'Kuis nomor')
        ->set('paginators.searchPage', 99)
        ->assertSet('paginators.searchPage', 2)
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 12, 'total' => 12, 'items' => __('ui.quiz_pagination_items_quizzes')]));
});

it('shows one owned quiz at a time and opens all owned quizzes from the section link', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    foreach (range(1, 5) as $number) {
        Quiz::query()->create([
            'user_id' => $owner->id,
            'title' => 'Kuis saya '.$number,
            'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
            'created_at' => now()->addSeconds($number),
            'updated_at' => now()->addSeconds($number),
        ]);
    }
    Quiz::query()->create([
        'user_id' => $otherUser->id,
        'title' => 'Kuis orang lain',
        'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
    ]);

    $component = Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->assertSee('Kuis saya 5')
        ->assertDontSee('Kuis saya 2')
        ->assertDontSee('Kuis orang lain')
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 1, 'total' => 5, 'items' => __('ui.quiz_pagination_items_quizzes')]))
        ->assertDontSee('Halaman ')
        ->assertSeeHtml('sticky bottom-[96px] z-20')
        ->assertSee('sticky top-0 z-30', false)
        ->assertSeeHtml('wire:click="gotoPage(1, \'ownPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(2, \'ownPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(3, \'ownPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(5, \'ownPage\')"')
        ->assertSeeHtml('&hellip;')
        ->assertDontSeeHtml('wire:click="gotoPage(4, \'ownPage\')"')
        ->assertSee(__('ui.quiz_view_all'));

    $component->call('nextPage', 'ownPage')
        ->assertSee('Kuis saya 4')
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 2, 'total' => 5, 'items' => __('ui.quiz_pagination_items_quizzes')]))
        ->assertDontSee('Halaman ')
        ->assertSeeHtml('wire:click="gotoPage(1, \'ownPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(2, \'ownPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(3, \'ownPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(5, \'ownPage\')"')
        ->assertSeeHtml('&hellip;')
        ->assertDontSeeHtml('wire:click="gotoPage(4, \'ownPage\')"')
        ->call('gotoPage', 3, 'ownPage')
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 3, 'total' => 5, 'items' => __('ui.quiz_pagination_items_quizzes')]))
        ->assertDontSeeHtml('wire:click="gotoPage(1, \'ownPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(2, \'ownPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(3, \'ownPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(4, \'ownPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(5, \'ownPage\')"')
        ->assertSeeHtml('&hellip;');

    $component->call('showMyQuizzes')
        ->assertSee('Semua kuis')
        ->assertSee('Kuis saya 1')
        ->assertSee('Kuis saya 2')
        ->assertSee('Kuis saya 3')
        ->assertSee('Kuis saya 4')
        ->assertSee('Kuis saya 5')
        ->assertDontSee('Kuis orang lain')
        ->assertSet('quizCreatorFilter', 'mine');
});

it('keeps quiz card titles to two lines and offers expansion when clipped', function () {
    $owner = User::factory()->create();
    $title = str_repeat('Judul kuis yang cukup panjang ', 8);
    Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => $title,
        'description' => 'Deskripsi kuis yang bisa dibuka.',
        'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
    ]);

    Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->assertSee($title)
        ->assertSeeHtml('data-quiz-card-title')
        ->assertSeeHtml('text-[15px]')
        ->assertSeeHtml('line-clamp-2')
        ->assertSeeHtml('data-quiz-card-toggle')
        ->assertSeeHtml('data-quiz-card-expand-icon')
        ->assertDontSeeHtml('titleExpanded')
        ->assertDontSeeHtml('descriptionExpanded')
        ->assertSee('Deskripsi kuis yang bisa dibuka.');
});

it('transitions quiz content while keeping the persistent bottom navigation', function () {
    $owner = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Kuis permainan',
        'questions' => [['prompt' => 'Pertanyaan?', 'choices' => ['A' => 'Jawaban'], 'answer' => 'A']],
    ]);

    Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->assertDispatched('quiz-game-started')
        ->assertSee('data-screen-variant="quiz-game"', false)
        ->assertSee('x-on:quiz-game-started.window', false)
        ->assertSee('wire:transition.navigate', false);
});

it('shows question number navigation and restores standard quiz answers when navigating', function () {
    $owner = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Kuis bernavigasi',
        'settings' => ['question_number_navigation' => true],
        'questions' => [
            ['prompt' => 'Pertanyaan satu?', 'choices' => ['A' => 'A1', 'B' => 'B1'], 'answers' => ['A']],
            ['prompt' => 'Pertanyaan dua?', 'choices' => ['A' => 'A2', 'B' => 'B2'], 'answers' => ['B']],
            ['prompt' => 'Pertanyaan tiga?', 'choices' => ['A' => 'A3', 'B' => 'B3'], 'answers' => ['A']],
        ],
    ]);

    Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->assertSee(__('ui.quiz_question_navigation'))
        ->assertSee(__('ui.quiz_navigate_question', ['number' => 3]))
        ->assertSee('navigationOpen = !navigationOpen', false)
        ->assertSee("'is-idle': navigationIdle && !navigationOpen", false)
        ->assertSee("!this.\$refs.questionNavigationToggle?.matches(':hover, :focus-visible')", false)
        ->assertSee('quiz-question-navigation-float', false)
        ->assertSee('data-current-question-number', false)
        ->assertSee('data-question-status="unanswered"', false)
        ->assertSee('wire:click="toggleQuestionDoubt(0)"', false)
        ->assertSee('aria-haspopup="dialog"', false)
        ->assertSee('role="dialog"', false)
        ->assertSee('aria-modal="true"', false)
        ->assertSee('aria-labelledby="quiz-question-navigation-title"', false)
        ->assertSee('quiz-question-navigation-overlay', false)
        ->assertSee('quiz-question-navigation-drawer', false)
        ->assertSee(__('ui.quiz_doubtful_label'))
        ->assertSee('bg-transparent text-dark', false)
        ->call('navigateToQuestion', 1)
        ->set('selectedAnswer', 'B')
        ->assertSee('data-question-answer="B"', false)
        ->call('submitAnswer')
        ->assertSee('data-question-answer="B"', false)
        ->assertSee('data-question-status="answered"', false)
        ->call('navigateToQuestion', 0)
        ->call('navigateToQuestion', 1)
        ->assertSet('activeQuestionIndex', 1)
        ->assertSet('selectedAnswer', 'B')
        ->assertSet('answerChecked', true)
        ->assertSet('score', 1)
        ->call('toggleQuestionDoubt', 1)
        ->assertSet('questionNavigationDoubts.1', true)
        ->assertSee('data-question-status="doubtful"', false)
        ->assertSee('bg-amber-100 text-amber-900', false)
        ->call('toggleQuestionDoubt', 1)
        ->assertSet('questionNavigationDoubts.1', false)
        ->assertSee('data-question-status="answered"', false)
        ->assertSee('bg-blue-100 text-blue-800', false);
});

it('groups categorized question navigation by category', function () {
    $owner = User::factory()->create();
    $startedAt = now()->startOfSecond();
    $this->travelTo($startedAt);
    $question = fn (string $prompt, int $number): array => [
        'number' => $number,
        'prompt' => $prompt,
        'choices' => ['A' => 'Benar', 'B' => 'Salah'],
        'answers' => ['A'],
        'points' => '1',
    ];
    $questionBank = [
        [
            'name' => 'TWK',
            'show_count' => null,
            'points_mode' => 'fixed',
            'points_value' => '1',
            'duration_minutes' => 5,
            'questions' => [$question('TWK satu?', 1), $question('TWK dua?', 2)],
        ],
        [
            'name' => 'TIU',
            'show_count' => null,
            'points_mode' => 'fixed',
            'points_value' => '1',
            'duration_minutes' => 8,
            'questions' => [$question('TIU satu?', 1)],
        ],
    ];
    $quiz = Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Kuis navigasi berkategori',
        'settings' => [
            'categorized' => true,
            'question_number_navigation' => true,
            'custom_category_duration' => true,
            'same_category_duration' => false,
        ],
        'categories' => array_map(static fn (array $category): array => ['name' => $category['name']], $questionBank),
        'question_bank' => $questionBank,
        'questions' => array_merge(...array_map(static fn (array $category): array => $category['questions'], $questionBank)),
    ]);

    $component = Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->assertSet('categorizedAttempt', true)
        ->assertSee('x-data="{ expanded: false }"', false)
        ->assertSee('5:00')
        ->assertSee('data-question-navigation-locked', false)
        ->assertSeeInOrder([
            'TWK',
            '5:00',
            __('ui.quiz_navigate_question', ['number' => 1]),
            __('ui.quiz_navigate_question', ['number' => 2]),
            'TIU',
            __('ui.quiz_category_locked', ['category' => 'TIU']),
        ])
        ->assertDontSee(__('ui.quiz_navigate_question', ['number' => 3]));

    $this->travelTo($startedAt->copy()->addSeconds(20));
    $component->set('selectedAnswer', 'A')
        ->call('navigateToQuestion', 1);
    $this->travelTo($startedAt->copy()->addSeconds(35));
    $component->set('selectedAnswer', 'B')
        ->call('advanceToNextCategory')
        ->assertSet('activeQuestionIndex', 2)
        ->assertSet('categoryElapsedSecondsByIndex.0', 35);

    $this->travelTo($startedAt->copy()->addSeconds(45));
    $component->set('selectedAnswer', 'A')
        ->call('advanceToNextCategory')
        ->assertSet('quizFinished', true)
        ->assertSet('quizElapsedSeconds', 45);

    expect(QuizAttempt::query()->where('quiz_id', $quiz->id)->value('duration_seconds'))->toBe(45);
});

it('rejects direct navigation into a locked category', function () {
    $owner = User::factory()->create();
    $category = fn (string $name, int $number): array => [
        'name' => $name,
        'duration_minutes' => 1,
        'points_mode' => 'fixed',
        'points_value' => '1',
        'questions' => [[
            'number' => $number,
            'prompt' => "$name question?",
            'choices' => ['A' => 'Answer'],
            'answers' => ['A'],
            'points' => '1',
        ]],
    ];
    $questionBank = [$category('First', 1), $category('Second', 1)];
    $quiz = Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Locked category quiz',
        'duration_minutes' => 2,
        'settings' => ['categorized' => true, 'question_number_navigation' => true, 'same_category_duration' => false],
        'categories' => array_map(static fn (array $item): array => ['name' => $item['name']], $questionBank),
        'question_bank' => $questionBank,
        'questions' => array_merge(...array_map(static fn (array $item): array => $item['questions'], $questionBank)),
    ]);

    Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->call('navigateToQuestion', 1)
        ->assertForbidden();
});

it('auto-advances timed categories and scores unanswered questions as wrong', function () {
    $owner = User::factory()->create();
    $question = fn (string $prompt, int $number): array => [
        'number' => $number,
        'prompt' => $prompt,
        'choices' => ['A' => 'Benar', 'B' => 'Salah'],
        'answers' => ['A'],
        'points' => '1',
    ];
    $questionBank = [
        [
            'name' => 'Pertama',
            'duration_minutes' => 1,
            'points_mode' => 'fixed',
            'points_value' => '1',
            'questions' => [$question('Soal pertama?', 1)],
        ],
        [
            'name' => 'Kedua',
            'duration_minutes' => 1,
            'points_mode' => 'fixed',
            'points_value' => '1',
            'questions' => [$question('Soal kedua?', 1)],
        ],
    ];
    $quiz = Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Kuis kategori bertimer',
        'duration_minutes' => 2,
        'settings' => [
            'categorized' => true,
            'question_number_navigation' => true,
            'custom_category_duration' => true,
            'same_category_duration' => false,
        ],
        'categories' => array_map(static fn (array $category): array => ['name' => $category['name']], $questionBank),
        'question_bank' => $questionBank,
        'questions' => array_merge(...array_map(static fn (array $category): array => $category['questions'], $questionBank)),
    ]);

    $component = Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz');

    $this->travel(61)->seconds();

    $component->call('expireQuiz')
        ->assertSet('activeQuestionIndex', 1)
        ->assertSet('quizFinished', false)
        ->assertSet('categoryElapsedSecondsByIndex.0', 60)
        ->set('selectedAnswer', 'A')
        ->call('advanceToNextCategory')
        ->assertSet('quizFinished', true)
        ->assertSet('score', 1)
        ->assertSet('quizElapsedSeconds', 60);

    $attempt = QuizAttempt::query()->where('quiz_id', $quiz->id)->firstOrFail();
    expect($attempt->duration_seconds)->toBe(60)
        ->and($attempt->result_snapshot['questions'][0]['selected_answers'])->toBe([])
        ->and($attempt->result_snapshot['questions'][0]['is_correct'])->toBeFalse();
});

it('keeps category navigation open under one shared duration', function () {
    $owner = User::factory()->create();
    $question = fn (string $prompt, int $number): array => [
        'number' => $number,
        'prompt' => $prompt,
        'choices' => ['A' => 'Benar', 'B' => 'Salah'],
        'answers' => ['A'],
        'points' => '1',
    ];
    $questionBank = [
        ['name' => 'Pertama', 'duration_minutes' => 30, 'questions' => [$question('Soal pertama?', 1)]],
        ['name' => 'Kedua', 'duration_minutes' => 30, 'questions' => [$question('Soal kedua?', 1)]],
    ];
    $quiz = Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Kuis durasi bersama',
        'duration_minutes' => 30,
        'settings' => [
            'categorized' => true,
            'question_number_navigation' => true,
            'custom_category_duration' => true,
            'same_category_duration' => true,
        ],
        'categories' => array_map(static fn (array $category): array => ['name' => $category['name']], $questionBank),
        'question_bank' => array_map(static fn (array $category): array => $category + ['points_mode' => 'fixed', 'points_value' => '1'], $questionBank),
        'questions' => array_merge(...array_map(static fn (array $category): array => $category['questions'], $questionBank)),
    ]);

    Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->assertDontSee('data-question-navigation-locked', false)
        ->call('navigateToQuestion', 1)
        ->assertSet('activeQuestionIndex', 1);
});

it('redirects to the first unanswered question and opens navigation before finishing a standard quiz', function () {
    $user = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => 'Kuis belum lengkap',
        'settings' => ['question_number_navigation' => true],
        'questions' => [
            ['prompt' => 'Satu?', 'choices' => ['A' => 'A', 'B' => 'B'], 'answers' => ['A']],
            ['prompt' => 'Dua?', 'choices' => ['A' => 'A', 'B' => 'B'], 'answers' => ['B']],
            ['prompt' => 'Tiga?', 'choices' => ['A' => 'A', 'B' => 'B'], 'answers' => ['A']],
        ],
    ]);

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->set('selectedAnswer', 'A')
        ->call('submitAnswer')
        ->call('nextQuestion')
        ->call('navigateToQuestion', 2)
        ->set('selectedAnswer', 'A')
        ->call('submitAnswer')
        ->call('nextQuestion')
        ->assertSet('activeQuestionIndex', 2)
        ->assertSet('quizFinished', false)
        ->assertSet('showQuestionReviewPrompt', true)
        ->assertSee(__('ui.quiz_review_prompt_message'))
        ->assertSee(__('ui.quiz_review_prompt_continue'))
        ->call('continueQuestionReview')
        ->assertSet('activeQuestionIndex', 1)
        ->assertSet('showQuestionReviewPrompt', false)
        ->assertDispatched('open-question-navigation');
});

it('redirects to a doubtful categorized question and opens navigation before finishing', function () {
    $user = User::factory()->create();
    $parsed = (new QuizTextParser)->parseCategorized(<<<'QUIZ'
Nama kuis: Kuis ragu
Navigasi nomor soal: Ya
Kategori: Umum
1.
Pertanyaan: Pertama?
Pilihan 1. A
Jawaban: 1
2.
Pertanyaan: Kedua?
Pilihan 1. B
Jawaban: 1
QUIZ);
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => $parsed['title'],
        'questions' => [],
        'settings' => $parsed['settings'],
        'categories' => [],
        'question_bank' => $parsed['categories'],
    ]);

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->call('toggleQuestionDoubt', 0)
        ->set('selectedAnswer', '1')
        ->call('nextQuestion')
        ->set('selectedAnswer', '1')
        ->call('nextQuestion')
        ->assertSet('activeQuestionIndex', 1)
        ->assertSet('quizFinished', false)
        ->assertSet('showQuestionReviewPrompt', true)
        ->assertSee(__('ui.quiz_review_prompt_message'))
        ->call('continueQuestionReview')
        ->assertSet('activeQuestionIndex', 0)
        ->assertSet('showQuestionReviewPrompt', false)
        ->assertDispatched('open-question-navigation');
});

it('saves question number navigation from the standard quiz editor', function () {
    $owner = User::factory()->create();

    $component = Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->call('newQuiz')
        ->set('title', 'Kuis dengan navigasi nomor')
        ->set('questionNumberNavigation', true)
        ->set('questions.0.prompt', 'Pertanyaan?')
        ->set('questions.0.choices.A', 'Jawaban')
        ->set('questions.0.choices.B', 'Pilihan B')
        ->set('questions.0.choices.C', 'Pilihan C')
        ->set('questions.0.choices.D', 'Pilihan D')
        ->set('questions.0.answers', ['A'])
        ->call('saveQuiz')
        ->assertHasNoErrors()
        ->assertDispatched('app-toast', message: __('ui.quiz_saved'), type: 'success');

    $quiz = Quiz::query()->where('title', 'Kuis dengan navigasi nomor')->firstOrFail();
    expect($quiz->settings)->toBe(['question_number_navigation' => true]);

    $component->call('editQuiz', $quiz->id)
        ->assertSet('questionNumberNavigation', true)
        ->assertSee(__('ui.quiz_question_number_navigation'));
});

it('shows quiz save validation failures in a toast without inline errors', function () {
    $owner = User::factory()->create();

    Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->call('newQuiz')
        ->call('saveQuiz')
        ->assertHasNoErrors()
        ->assertDispatched('app-toast', message: __('ui.quiz_name_required'), type: 'error');
});

it('rejects question number navigation when a quiz has not enabled it', function () {
    $owner = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Kuis tanpa navigasi nomor',
        'questions' => [
            ['prompt' => 'Pertanyaan satu?', 'choices' => ['A' => 'A1'], 'answers' => ['A']],
            ['prompt' => 'Pertanyaan dua?', 'choices' => ['A' => 'A2'], 'answers' => ['A']],
        ],
    ]);

    Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->call('navigateToQuestion', 1)
        ->assertForbidden();
});

it('keeps categorized quiz selections while moving by question number', function () {
    $owner = User::factory()->create();
    $parsed = (new QuizTextParser)->parseCategorized(<<<'QUIZ'
Nama kuis: Navigasi kategori
Navigasi nomor soal: Ya
Kategori: Umum
1. Pertanyaan pertama
Pertanyaan: Pilih satu?
Pilihan 1. Satu
Pilihan 2. Dua
Jawaban: 1
2. Pertanyaan kedua
Pertanyaan: Pilih dua?
Pilihan 1. Satu
Pilihan 2. Dua
Jawaban: 2
QUIZ);
    $category = $parsed['categories'][0];
    $quiz = Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => $parsed['title'],
        'questions' => [],
        'settings' => $parsed['settings'],
        'categories' => [['name' => 'Umum', 'show_count' => null, 'points_mode' => 'fixed', 'points_value' => '1']],
        'question_bank' => [$category],
    ]);

    Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->assertSee('grid grid-cols-[1fr_auto_1fr] items-center gap-2', false)
        ->assertSee('wire:click="toggleQuestionDoubt(0)"', false)
        ->call('toggleQuestionDoubt', 0)
        ->assertSet('questionNavigationDoubts.0', true)
        ->set('selectedAnswer', '1')
        ->call('navigateToQuestion', 1)
        ->set('selectedAnswer', '2')
        ->assertSee('data-question-answer="B"', false)
        ->call('navigateToQuestion', 0)
        ->assertSet('selectedAnswer', '1')
        ->call('navigateToQuestion', 1)
        ->assertSet('selectedAnswer', '2')
        ->assertSet('activeQuestionIndex', 1)
        ->assertSee('data-question-answer="B"', false);
});

it('places quiz edit and delete actions inside a closed overflow menu', function () {
    $owner = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Kuis milikku',
        'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
    ]);

    Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->assertSee('Kuis milikku')
        ->assertSee(__('ui.more'))
        ->assertSeeHtml('data-quiz-card-menu-toggle')
        ->assertSeeHtml('data-quiz-card-menu-panel hidden role="menu"')
        ->assertDontSeeHtml('x-show="open"')
        ->assertSeeHtml('wire:click="editQuiz('.$quiz->id.')" role="menuitem"')
        ->assertSeeHtml('wire:click="deleteQuiz('.$quiz->id.')"');
});

it('opens quiz ranking in a modal over the result and returns to the result when closed', function () {
    $owner = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Kuis peringkat',
        'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
    ]);

    Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->set('selectedAnswer', 'A')
        ->call('submitAnswer')
        ->call('nextQuestion')
        ->assertSet('quizFinished', true)
        ->call('showQuizRanking', $quiz->id)
        ->assertSet('showingRanking', true)
        ->assertSet('quizFinished', true)
        ->assertSee('aria-labelledby="quiz-ranking-title"', false)
        ->assertSee(__('ui.quiz_ranking'))
        ->assertSee(__('ui.quiz_finished'))
        ->call('closeQuizRanking')
        ->assertSet('showingRanking', false)
        ->assertSet('quizFinished', true)
        ->assertSee(__('ui.quiz_finished'));
});

it('opens quiz ranking in a modal from a quiz library card', function () {
    $owner = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Peringkat dari kartu',
        'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
    ]);

    Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->assertSeeHtml('wire:click="showQuizRanking('.$quiz->id.')"')
        ->call('showQuizRanking', $quiz->id)
        ->assertSet('activeQuizId', null)
        ->assertSet('showingRanking', true)
        ->assertSee('aria-labelledby="quiz-ranking-title"', false)
        ->assertSee('Peringkat dari kartu')
        ->call('closeQuizRanking')
        ->assertSet('showingRanking', false)
        ->assertSee('Peringkat dari kartu')
        ->assertDontSee('aria-labelledby="quiz-ranking-title"', false);
});

it('places the quiz result back button at the upper left of the result card', function () {
    $owner = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Kuis ringkasan',
        'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
    ]);

    $component = Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz');

    $this->travel(83)->seconds();

    $component->set('selectedAnswer', 'A')
        ->call('submitAnswer')
        ->assertSee(__('ui.quiz_show_result'))
        ->assertSeeHtml('class="btn h-12 w-full px-8 py-3 text-base"')
        ->call('nextQuestion')
        ->assertSet('quizFinished', true)
        ->assertSee(__('ui.quiz_finished'))
        ->assertSee('Kuis ringkasan')
        ->assertSee('1 menit')
        ->assertSee('100%')
        ->assertSee('30 menit')
        ->assertSeeHtml('wire:click="backToLibrary"')
        ->assertSeeHtml('title="Kembali"')
        ->assertSeeHtml('aria-label="Kembali"')
        ->assertSeeHtml('class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark')
        ->assertDontSeeHtml('wire:click="backToLibrary" title="Kembali" aria-label="Kembali" class="grid size-11 place-items-center rounded-xl bg-light text-dark"');
});

it('places the global ranking back button at the left side of the card header', function () {
    $owner = User::factory()->create();
    Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Kuis peringkat global',
        'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
    ]);

    Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->call('showGlobalRanking')
        ->assertSeeHtml('wire:click="backToLibrary"')
        ->assertSeeHtml('aria-label="Kembali"')
        ->assertSeeHtml('class="grid size-10 shrink-0')
        ->assertSee(__('ui.quiz_global_ranking'))
        ->assertDontSeeHtml('mx-auto grid size-11 place-items-center rounded-xl bg-light text-dark');
});

it('finds quizzes when the search text appears anywhere in the title', function () {
    $owner = User::factory()->create();
    $viewer = User::factory()->create();

    Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Belajar Akuntansi Dasar',
        'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
    ]);

    $component = Livewire::actingAs($viewer)
        ->test(QuizLibrary::class)
        ->set('quizSearch', 'Akuntansi')
        ->assertSee('Belajar Akuntansi Dasar');

    $component->call('showAllQuizzes')
        ->assertSet('quizSearch', '')
        ->assertSee('Belajar Akuntansi Dasar');
});

it('finds quizzes when the search text appears anywhere in the creator name', function () {
    $owner = User::factory()->create(['name' => 'Nadia Putri']);
    $viewer = User::factory()->create();

    Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Kuis Pengetahuan Umum',
        'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
    ]);

    Livewire::actingAs($viewer)
        ->test(QuizLibrary::class)
        ->set('quizSearch', 'Putri')
        ->assertSee('Kuis Pengetahuan Umum')
        ->assertSee('Nadia Putri');
});

it('finds quizzes when the search text appears anywhere in the description', function () {
    $owner = User::factory()->create();
    $viewer = User::factory()->create();

    Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Kuis Pengetahuan Umum',
        'description' => 'Materi khusus tentang astronomi dasar.',
        'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
    ]);

    Livewire::actingAs($viewer)
        ->test(QuizLibrary::class)
        ->set('quizSearch', 'astronomi')
        ->assertSee('Kuis Pengetahuan Umum');
});

it('preserves question line breaks when saving and displays them in a quiz', function () {
    $user = User::factory()->create();
    $prompt = "(1) Kreativitas merupakan sumber daya yang tidak terbatas dan inklusif.\n(2) Tidak terbatas karena semakin dimanfaatkan, kreativitas tidak akan habis.\n(3) Bersifat inklusif karena kreativitas merupakan hak milik semua orang.";
    $description = 'Kuis tentang kreativitas.';

    $component = Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('newQuiz')
        ->set('title', 'Kreativitas')
        ->set('description', $description)
        ->set('durationMinutes', 30)
        ->set('questions.0.prompt', $prompt)
        ->set('questions.0.choices', ['A' => 'Pilihan A', 'B' => 'Pilihan B'])
        ->set('questions.0.answers', ['B'])
        ->call('saveQuiz')
        ->assertHasNoErrors();

    $quiz = Quiz::query()->where('user_id', $user->id)->where('title', 'Kreativitas')->firstOrFail();
    expect($quiz->questions[0]['prompt'])->toBe($prompt);

    $component->call('startQuiz', $quiz->id)
        ->assertSet('pendingQuizId', $quiz->id)
        ->assertSet('quizStartedAt', null)
        ->assertSee(__('ui.quiz_intro_title'))
        ->assertSee($description)
        ->assertSee(__('ui.quiz_question_count', ['count' => 1]))
        ->assertSee(__('ui.quiz_intro_duration', ['minutes' => 30]))
        ->assertSee('fixed inset-0 z-[60] flex items-center justify-center bg-black/50 py-4', false)
        ->assertSee('mx-4 max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-[430px] space-y-4 overflow-y-auto rounded-3xl bg-white p-5 shadow-2xl', false)
        ->assertSee('border border-dark/10 bg-white p-3', false)
        ->assertSee('text-dark/75', false)
        ->assertDontSee($prompt);

    expect(DB::table('quiz_participants')->where('quiz_id', $quiz->id)->where('user_id', $user->id)->count())->toBe(0);

    $component->call('beginQuiz')
        ->assertSet('pendingQuizId', null)
        ->assertNotSet('quizStartedAt', null)
        ->assertSee('whitespace-pre-wrap break-words')
        ->assertSee('(1) Kreativitas merupakan sumber daya yang tidak terbatas dan inklusif.')
        ->assertSee('(2) Tidak terbatas karena semakin dimanfaatkan, kreativitas tidak akan habis.');

    expect(DB::table('quiz_participants')->where('quiz_id', $quiz->id)->where('user_id', $user->id)->count())->toBe(1);
});

it('restores a legacy solo quiz and its progress after a page reload', function () {
    $user = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => 'Kuis lanjut setelah reload',
        'questions' => [
            ['prompt' => 'Soal satu?', 'choices' => ['A' => 'Salah', 'B' => 'Benar'], 'answers' => ['B']],
            ['prompt' => 'Soal dua?', 'choices' => ['A' => 'Salah', 'B' => 'Benar'], 'answers' => ['B']],
        ],
    ]);

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->set('selectedAnswer', 'B')
        ->call('submitAnswer')
        ->call('nextQuestion')
        ->set('selectedAnswer', 'A');

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->assertSet('activeQuizId', $quiz->id)
        ->assertSet('activeQuestionIndex', 1)
        ->assertSet('score', 1)
        ->assertSet('selectedAnswer', 'A')
        ->assertSee('Soal dua?');
});

it('normalizes a single checkbox answer string into the answers array', function () {
    Livewire::actingAs(User::factory()->create())->test(QuizLibrary::class)
        ->set('selectedAnswers', '3')
        ->assertSet('selectedAnswers', ['3']);
});

it('keeps multi-select choices scoped to the active question without live checkbox requests', function () {
    $user = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => 'Kuis pilihan ganda',
        'settings' => ['question_number_navigation' => true],
        'questions' => [
            ['prompt' => 'Pilih dua pada soal pertama.', 'choices' => ['A' => 'A', 'B' => 'B', 'C' => 'C'], 'answers' => ['A', 'C']],
            ['prompt' => 'Pilih dua pada soal kedua.', 'choices' => ['A' => 'A', 'B' => 'B', 'C' => 'C'], 'answers' => ['B', 'C']],
        ],
    ]);

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->assertSee('wire:model="selectedAnswers"', false)
        ->assertDontSee('wire:model.live="selectedAnswers"', false)
        ->assertSee('wire:key="quiz-attempt-', false)
        ->set('selectedAnswers', ['A', 'C'])
        ->call('navigateToQuestion', 1)
        ->assertSet('selectedAnswers', [])
        ->assertSet('questionNavigationState.0.selected_answers', ['A', 'C'])
        ->set('selectedAnswers', ['B', 'C'])
        ->call('navigateToQuestion', 0)
        ->assertSet('selectedAnswers', ['A', 'C']);
});

it('restores a categorized solo attempt snapshot after a page reload', function () {
    $user = User::factory()->create();
    $parsed = (new QuizTextParser)->parseCategorized(<<<'QUIZ'
Nama kuis: Kuis kategori lanjut
Kategori: TWK
1. Konteks
Pertanyaan: Soal satu?
Pilihan 1. Salah
Pilihan 2. Benar
Jawaban: 2
QUIZ);
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => $parsed['title'],
        'duration_minutes' => 30,
        'questions' => $parsed['categories'][0]['questions'],
        'settings' => $parsed['settings'],
        'categories' => [['name' => 'TWK', 'show_count' => null, 'points_mode' => 'fixed', 'points_value' => '1']],
        'question_bank' => $parsed['categories'],
    ]);

    $component = Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->set('selectedAnswers', ['2']);
    $attemptId = $component->get('activeAttemptId');

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->assertSet('activeQuizId', $quiz->id)
        ->assertSet('categorizedAttempt', true)
        ->assertSet('activeAttemptId', $attemptId)
        ->assertSet('selectedAnswers', ['2'])
        ->assertSet('attemptQuestions.0.prompt', 'Konteks'."\n".'Soal satu?');

    expect(QuizAttempt::query()->findOrFail($attemptId)->status)->toBe('in_progress');
});

it('can cancel a quiz summary without starting the quiz', function () {
    $user = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => 'Kuis untuk dibatalkan',
        'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
    ]);

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->assertSee('href="'.route('more').'"', false)
        ->call('startQuiz', $quiz->id)
        ->assertSee(__('ui.quiz_intro_title'))
        ->assertSee('href="'.route('more').'"', false)
        ->call('cancelQuizIntro')
        ->assertSet('pendingQuizId', null)
        ->assertSee('href="'.route('more').'"', false)
        ->assertDontSee(__('ui.quiz_intro_title'));

    expect(DB::table('quiz_participants')->where('quiz_id', $quiz->id)->where('user_id', $user->id)->count())->toBe(0);
});

it('shows categorized quiz settings in the pre-start summary', function () {
    $user = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => 'Kuis berkategori dengan pengaturan',
        'duration_minutes' => 45,
        'questions' => [['prompt' => 'Question?', 'choices' => ['1' => 'Answer'], 'answers' => ['1']]],
        'settings' => [
            'categorized' => true,
            'randomize_questions' => true,
            'randomize_choices' => false,
            'choice_label' => '123',
            'same_choice_label' => false,
            'immediate_correction' => true,
            'final_correction' => false,
        ],
        'categories' => [[
            'name' => 'TWK',
            'show_count' => 1,
            'points_mode' => 'fixed',
            'points_value' => '2',
            'choice_label' => 'inherit',
        ]],
        'question_bank' => [[
            'name' => 'TWK',
            'show_count' => 1,
            'points_mode' => 'fixed',
            'points_value' => '2',
            'choice_label' => 'inherit',
            'questions' => [['prompt' => 'Question?', 'choices' => ['1' => 'Answer'], 'answers' => ['1'], 'points' => '1']],
        ]],
    ]);

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->assertSee(__('ui.quiz_import_settings'))
        ->assertSee(__('ui.quiz_randomize_questions'))
        ->assertSee(__('ui.quiz_randomize_choices'))
        ->assertSee(__('ui.quiz_immediate_correction'))
        ->assertSee(__('ui.quiz_final_correction'))
        ->assertDontSee(__('ui.quiz_choice_label'))
        ->assertDontSee(__('ui.quiz_same_choice_label'))
        ->assertSee('TWK')
        ->assertSee(__('ui.quiz_show_per_category'))
        ->assertSee(__('ui.quiz_point_rule_fixed'))
        ->assertSee(__('ui.quiz_intro_fixed_points', ['points' => '2']))
        ->assertSee('2');
});

it('centers both actions in the active team modal', function () {
    $user = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => 'Kuis tim aktif',
        'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
    ]);
    QuizTeam::query()->create([
        'quiz_id' => $quiz->id,
        'leader_id' => $user->id,
        'name' => 'Tim aktif',
        'member_ids' => [$user->id],
        'members' => [['id' => $user->id, 'name' => $user->name]],
        'invitee_ids' => [],
    ]);

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('openQuizTeams', $quiz->id)
        ->assertSee(__('ui.quiz_team_active_title'))
        ->assertSee('fixed inset-0 z-[60] flex items-center justify-center bg-black/50 py-4', false)
        ->assertSee('mx-4 max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-[430px] space-y-4 overflow-y-auto rounded-3xl bg-white p-5 shadow-2xl', false)
        ->assertSee('text-dark/75', false)
        ->assertSee(__('ui.quiz_team_active_banner'))
        ->assertSee('Tim aktif')
        ->assertSee(__('ui.quiz_team_enter'))
        ->assertSeeHtml('fixed bottom-[100px]')
        ->assertSeeHtml('class="h-24 shrink-0" aria-hidden="true"')
        ->assertSeeHtml('class="grid min-h-11 min-w-0 flex-1 place-items-center rounded-xl bg-main px-4 text-center text-sm font-semibold text-on-main"')
        ->assertSee(__('ui.quiz_team_see_active'));
});

it('imports, samples, scores, reviews, and restores categorized quiz attempt snapshots', function () {
    $user = User::factory()->create();
    $text = <<<'QUIZ'
Nama kuis: Simulasi SKD
Deskripsi kuis: Latihan TWK dan TKP
Waktu pengerjaan (menit): 30
Acak soal: Tidak
Acak pilihan: Ya
Samakan durasi: Ya
Label pilihan: 123
Koreksi langsung: Ya
Koreksi akhir: Ya
Tampil: 1;0;1
Nilai: 5;5;set

Kategori: TWK
1. Bacalah konteks.

Pertanyaan: Soal TWK pertama?
Pilihan 1. Pilihan satu
Pilihan 2. Pilihan dua
Jawaban: 2
Pembahasan: Baris pembahasan satu.
Baris pembahasan dua.
2. Konteks soal kedua.
Pertanyaan: Soal TWK kedua?
Pilihan 1. A
Pilihan 2. B
Jawaban: 1

Kategori: TIU
1. Kategori ini disimpan tetapi tidak ditampilkan.
Pertanyaan: Soal TIU?
Pilihan 1. A
Jawaban: 1

Kategori: TKP
1. Bacalah situasi.
Pertanyaan: Soal TKP?
Nilai: 2.5
Pilihan 1. Satu
Pilihan 2. Dua
Jawaban: 1
Pembahasan: TKP selesai.
QUIZ;

    $component = Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startTextImport')
        ->set('extractedText', $text)
        ->call('parseExtractedText')
        ->assertSet('advancedQuizImport', true)
        ->assertSee(__('ui.quiz_import_preview'))
        ->assertSee('TWK')
        ->assertSee('Baris pembahasan dua.')
        ->assertHasNoErrors()
        ->call('saveQuiz')
        ->assertHasNoErrors();

    $quiz = Quiz::query()->where('title', 'Simulasi SKD')->firstOrFail();
    expect($quiz->categories)->toHaveCount(3)
        ->and($quiz->question_bank[1]['name'])->toBe('TIU')
        ->and($quiz->question_bank[1]['questions'])->toHaveCount(1)
        ->and($quiz->question_bank[2]['questions'][0]['points'])->toBe('2.5')
        ->and($quiz->questions)->toHaveCount(4);

    $component->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->assertSet('attemptQuestions.0.category', 'TWK')
        ->assertSet('attemptQuestions.1.category', 'TKP')
        ->assertDontSee('correct_answers');

    $attemptQuestion = $component->get('attemptQuestions.0');
    expect(array_column($attemptQuestion['choices'], 'label'))->toBe(['1', '2'])
        ->and(array_key_exists('correct_answers', $attemptQuestion))->toBeFalse();

    $component->set('selectedAnswer', '2')
        ->call('submitAnswer')
        ->assertSet('lastAnswerCorrect', true)
        ->assertSet('lastAnswerPointsHundredths', 500)
        ->assertSee('Baris pembahasan satu.')
        ->call('nextQuestion')
        ->assertSet('activeQuestionIndex', 1)
        ->set('selectedAnswer', '1')
        ->call('submitAnswer')
        ->assertSet('lastAnswerCorrect', true)
        ->assertSet('lastAnswerPointsHundredths', 250)
        ->call('nextQuestion')
        ->assertSet('quizFinished', true)
        ->assertSee('7.50 / 7.50')
        ->assertSee(__('ui.quiz_category_results'))
        ->assertSee(__('ui.quiz_answer_review'))
        ->assertSee('overflow-y-auto overscroll-contain', false)
        ->assertSee('Soal TWK pertama?')
        ->assertSee('Soal TKP?');

    $attempt = QuizAttempt::query()->where('quiz_id', $quiz->id)->where('user_id', $user->id)->firstOrFail();
    expect($attempt->status)->toBe('completed')
        ->and($attempt->score)->toBe(2)
        ->and($attempt->total_questions)->toBe(2)
        ->and((float) $attempt->score_points)->toBe(7.5)
        ->and((float) $attempt->max_score_points)->toBe(7.5)
        ->and($attempt->result_snapshot['questions'][0]['choices'])->toHaveCount(2)
        ->and($attempt->result_snapshot['category_scores'])->toHaveCount(2);

    $changedBank = $quiz->question_bank;
    $changedBank[0]['questions'][0]['prompt'] = 'Teks kuis telah diubah.';
    $quiz->question_bank = $changedBank;
    $quiz->save();

    $component->call('backToLibrary')
        ->call('showQuizHistory', $quiz->id)
        ->assertSee(__('ui.quiz_history'))
        ->call('showAttemptHistory', $attempt->id)
        ->assertSee('Soal TWK pertama?')
        ->assertDontSee('Teks kuis telah diubah.')
        ->assertSee('Baris pembahasan dua.');
});

it('saves quiz settings and every question edited in the import preview', function () {
    $user = User::factory()->create();
    $text = <<<'QUIZ'
Nama kuis: Kuis sebelum edit
Kategori: TWK
1. Bacaan awal.
Pertanyaan: Soal pertama?
Pilihan 1. Satu
Pilihan 2. Dua
Jawaban: 1
Pembahasan: Bahasan pertama.
2. Bacaan kedua.
Pertanyaan: Soal kedua?
Pilihan 1. Merah
Pilihan 2. Biru
Jawaban: 2
QUIZ;

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startTextImport')
        ->set('extractedText', $text)
        ->call('parseExtractedText')
        ->assertDispatched('app-toast', message: __('ui.quiz_preview_reextracted'))
        ->assertDispatched('app-toast', message: __('ui.quiz_reextracting'), type: 'loading', duration: 0, key: 'quiz-text-operation', minDuration: 600)
        ->assertSee('<details', false)
        ->assertSee('<summary', false)
        ->assertSee('x-data="{ openCategory: null, openQuestion: null, openMenu: null }"', false)
        ->assertSee('openCategory === 0 ? null : 0', false)
        ->assertSee('x-on:click="openCategory = openCategory === 0 ? null : 0"', false)
        ->assertSee("openMenu === 'question-0-0' ? null : 'question-0-0'", false)
        ->assertDontSee('wire:poll.5s', false)
        ->assertSee("openQuestion === '0:0' ? null : '0:0'", false)
        ->assertSee("x-show=\"openQuestion === '0:0'\"", false)
        ->assertSee('quiz-category-sticky-header sticky', false)
        ->assertSee(__('ui.quiz_sync_extracted_text'))
        ->assertSee(__('ui.quiz_reextract_text'))
        ->assertSee('wire:target="parseExtractedText"', false)
        ->assertSee('wire:target="syncExtractedTextFromAdvancedQuiz"', false)
        ->assertSee('animate-spin', false)
        ->assertSee(__('ui.quiz_more_actions'))
        ->assertSee(__('ui.quiz_add_question_short'))
        ->assertSee('wire:model.live.debounce.500ms="advancedSettings.randomize_questions"', false)
        ->assertSee('wire:model.live.debounce.500ms="advancedCategories.0.questions.1.prompt"', false)
        ->set('title', 'Kuis setelah edit')
        ->set('description', 'Deskripsi hasil edit')
        ->set('advancedCategories.0.duration_minutes', 45)
        ->set('advancedSettings.randomize_questions', true)
        ->set('advancedSettings.randomize_choices', true)
        ->set('advancedSettings.choice_label', '123')
        ->set('advancedSettings.immediate_correction', true)
        ->set('advancedSettings.final_correction', true)
        ->set('advancedSettings.question_number_navigation', true)
        ->set('advancedCategories.0.name', 'TWK Revisi')
        ->set('advancedCategories.0.show_count', 1)
        ->set('advancedCategories.0.points_mode', 'set')
        ->set('advancedCategories.0.questions.0.prompt', "Bacaan revisi.\nPertanyaan revisi pertama?")
        ->set('advancedCategories.0.questions.0.choices.1', 'Opsi satu revisi')
        ->set('advancedCategories.0.questions.0.answers', ['1', '2'])
        ->set('advancedCategories.0.questions.0.points', '2.5')
        ->set('advancedCategories.0.questions.0.explanation', "Bahasan revisi.\nBaris kedua.")
        ->set('advancedCategories.0.questions.1.prompt', 'Soal kedua revisi?')
        ->set('advancedCategories.0.questions.1.answers', ['1'])
        ->set('advancedCategories.0.questions.1.points', '4')
        ->call('saveQuiz')
        ->assertHasNoErrors();

    $quiz = Quiz::query()->where('title', 'Kuis setelah edit')->firstOrFail();
    expect($quiz->description)->toBe('Deskripsi hasil edit')
        ->and($quiz->duration_minutes)->toBe(45)
        ->and($quiz->settings)->toMatchArray([
            'randomize_questions' => true,
            'randomize_choices' => true,
            'choice_label' => '123',
            'immediate_correction' => true,
            'final_correction' => true,
        ])
        ->and($quiz->question_bank[0]['name'])->toBe('TWK Revisi')
        ->and($quiz->question_bank[0]['show_count'])->toBe(1)
        ->and($quiz->question_bank[0]['points_mode'])->toBe('set')
        ->and($quiz->question_bank[0]['questions'][0]['prompt'])->toBe("Bacaan revisi.\nPertanyaan revisi pertama?")
        ->and($quiz->question_bank[0]['questions'][0]['choices']['1'])->toBe('Opsi satu revisi')
        ->and($quiz->question_bank[0]['questions'][0]['answers'])->toBe(['1', '2'])
        ->and($quiz->question_bank[0]['questions'][0]['points'])->toBe('2.5')
        ->and($quiz->question_bank[0]['questions'][0]['explanation'])->toBe("Bahasan revisi.\nBaris kedua.")
        ->and($quiz->question_bank[0]['questions'][1]['prompt'])->toBe('Soal kedua revisi?')
        ->and($quiz->question_bank[0]['questions'][1]['answers'])->toBe(['1'])
        ->and($quiz->question_bank[0]['questions'][1]['points'])->toBe('4');
});

it('creates a categorized quiz manually with categories, questions, settings, and points', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('newCategorizedQuiz')
        ->assertSet('advancedQuizImport', true)
        ->assertSet('manualCategorizedQuiz', true)
        ->assertSee(__('ui.quiz_create_categorized_manual'))
        ->assertSee('id="quiz-advanced-title"', false)
        ->call('addAdvancedQuestion', 0)
        ->call('addAdvancedCategory')
        ->set('title', 'Kuis manual kategori')
        ->set('description', 'Dibuat dari form')
        ->set('durationMinutes', 60)
        ->set('advancedSettings.randomize_questions', true)
        ->set('advancedSettings.randomize_choices', true)
        ->set('advancedSettings.choice_label', 'abc')
        ->set('advancedSettings.immediate_correction', true)
        ->set('advancedSettings.final_correction', true)
        ->set('advancedSettings.question_number_navigation', true)
        ->set('advancedCategories.0.name', 'TWK')
        ->set('advancedCategories.0.show_count', 2)
        ->set('advancedCategories.0.points_mode', 'set')
        ->set('advancedCategories.0.questions.0.prompt', 'Soal TWK satu?')
        ->set('advancedCategories.0.questions.0.choices.1', 'Benar satu')
        ->set('advancedCategories.0.questions.0.answers', ['1'])
        ->set('advancedCategories.0.questions.0.points', '2.5')
        ->set('advancedCategories.0.questions.1.prompt', 'Soal TWK dua?')
        ->set('advancedCategories.0.questions.1.choices.2', 'Benar dua')
        ->set('advancedCategories.0.questions.1.answers', ['2'])
        ->set('advancedCategories.0.questions.1.points', '3')
        ->set('advancedCategories.1.name', 'TIU')
        ->set('advancedCategories.1.questions.0.prompt', 'Soal TIU?')
        ->set('advancedCategories.1.questions.0.choices.1', 'Jawaban TIU')
        ->set('advancedCategories.1.questions.0.answers', ['1'])
        ->set('advancedSettings.same_category_duration', false)
        ->set('advancedSettings.custom_category_duration', true)
        ->assertSet('durationMinutes', 60)
        ->set('advancedCategories.0.duration_minutes', 40)
        ->assertSet('durationMinutes', 70)
        ->set('advancedCategories.1.duration_minutes', 20)
        ->assertSet('durationMinutes', 60)
        ->call('saveQuiz')
        ->assertHasNoErrors();

    $quiz = Quiz::query()->where('title', 'Kuis manual kategori')->firstOrFail();
    expect($quiz->question_bank)->toHaveCount(2)
        ->and($quiz->duration_minutes)->toBe(60)
        ->and($quiz->question_bank[0]['duration_minutes'])->toBe(40)
        ->and($quiz->question_bank[1]['duration_minutes'])->toBe(20)
        ->and($quiz->question_bank[0]['questions'])->toHaveCount(2)
        ->and($quiz->question_bank[0]['points_mode'])->toBe('set')
        ->and($quiz->question_bank[0]['questions'][0]['points'])->toBe('2.5')
        ->and($quiz->question_bank[1]['name'])->toBe('TIU')
        ->and($quiz->question_bank[1]['questions'][0]['prompt'])->toBe('Soal TIU?')
        ->and($quiz->settings)->toMatchArray([
            'randomize_questions' => true,
            'randomize_choices' => true,
            'choice_label' => 'abc',
            'immediate_correction' => true,
            'final_correction' => true,
            'question_number_navigation' => true,
        ]);

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('editQuiz', $quiz->id)
        ->assertSet('durationMinutes', 60)
        ->assertSet('advancedSettings.custom_category_duration', true)
        ->assertSet('advancedCategories.0.duration_minutes', 40)
        ->assertSet('advancedCategories.1.duration_minutes', 20);
});

it('rejects categorized quiz durations whose combined category time exceeds the limit', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('newCategorizedQuiz')
        ->call('addAdvancedCategory')
        ->set('advancedSettings.same_category_duration', false)
        ->set('advancedSettings.custom_category_duration', true)
        ->set('advancedCategories.0.duration_minutes', 100)
        ->set('advancedCategories.1.duration_minutes', 100)
        ->call('saveQuiz')
        ->assertHasNoErrors()
        ->assertDispatched('app-toast');
});

it('keeps category durations equal when the same-duration option is enabled', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('newCategorizedQuiz')
        ->call('addAdvancedCategory')
        ->set('durationMinutes', 15)
        ->assertSet('advancedCategories.0.duration_minutes', 15)
        ->assertSet('advancedCategories.1.duration_minutes', 15)
        ->assertSee('wire:model.live.debounce.500ms="durationMinutes"', false)
        ->assertDontSee('wire:model.live.debounce.500ms="advancedCategories.0.duration_minutes"', false);
});

it('uses the editable overall duration for every category when durations are synchronized', function () {
    $user = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => 'Durasi seragam',
        'questions' => [],
        'duration_minutes' => 30,
        'settings' => [
            'categorized' => true,
            'custom_category_duration' => true,
            'same_category_duration' => true,
            'randomize_questions' => false,
            'randomize_choices' => false,
            'choice_label' => 'ABC',
            'same_choice_label' => true,
            'question_number_navigation' => false,
            'immediate_correction' => false,
            'final_correction' => false,
        ],
        'categories' => [],
        'question_bank' => [
            ['name' => 'TWK', 'duration_minutes' => 30, 'show_count' => 1, 'points_mode' => 'fixed', 'points_value' => '1', 'questions' => [['prompt' => 'TWK?', 'choices' => ['1' => 'Ya'], 'answers' => ['1'], 'points' => '1', 'explanation' => '']]],
            ['name' => 'TIU', 'duration_minutes' => 30, 'show_count' => 1, 'points_mode' => 'fixed', 'points_value' => '1', 'questions' => [['prompt' => 'TIU?', 'choices' => ['1' => 'Ya'], 'answers' => ['1'], 'points' => '1', 'explanation' => '']]],
        ],
    ]);

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('editQuiz', $quiz->id)
        ->set('durationMinutes', 45)
        ->call('saveQuiz')
        ->assertHasNoErrors();

    $quiz->refresh();
    expect($quiz->duration_minutes)->toBe(45)
        ->and(array_column($quiz->question_bank, 'duration_minutes'))->toBe([45, 45]);
});

it('shows each category duration in the quiz settings summary', function () {
    $user = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => 'Ringkasan durasi kategori',
        'questions' => [],
        'duration_minutes' => 50,
        'settings' => ['categorized' => true, 'custom_category_duration' => true],
        'categories' => [[
            'name' => 'TWK', 'show_count' => 1, 'duration_minutes' => 20, 'points_mode' => 'fixed', 'points_value' => '1',
        ], [
            'name' => 'TIU', 'show_count' => 1, 'duration_minutes' => 30, 'points_mode' => 'fixed', 'points_value' => '1',
        ]],
        'question_bank' => [
            ['name' => 'TWK', 'show_count' => 1, 'duration_minutes' => 20, 'questions' => [['prompt' => 'Satu?']]],
            ['name' => 'TIU', 'show_count' => 1, 'duration_minutes' => 30, 'questions' => [['prompt' => 'Dua?']]],
        ],
    ]);

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->assertSee(__('ui.quiz_category_duration'))
        ->assertSee(__('ui.quiz_intro_duration', ['minutes' => 20]))
        ->assertSee(__('ui.quiz_intro_duration', ['minutes' => 30]));
});

it('shows the selected question count on categorized quiz cards and falls back to the full bank', function () {
    $user = User::factory()->create();
    $questions = array_fill(0, 13, ['prompt' => 'Soal', 'choices' => ['1' => 'Opsi'], 'answers' => ['1']]);
    $categorizedQuiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => 'Kuis dengan soal terpilih',
        'questions' => [],
        'settings' => ['categorized' => true],
        'categories' => [],
        'question_bank' => [[
            'name' => 'TWK', 'show_count' => 3, 'questions' => $questions,
        ], [
            'name' => 'TIU', 'show_count' => null, 'questions' => $questions,
        ], [
            'name' => 'Tidak tampil', 'show_count' => 0, 'questions' => $questions,
        ]],
    ]);
    $legacyQuiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => 'Kuis biasa tanpa pengaturan tampil',
        'questions' => $questions,
    ]);

    $component = Livewire::actingAs($user)->test(QuizLibrary::class)->call('showAllQuizzes');
    expect($categorizedQuiz->selectedQuestionCount())->toBe(16)
        ->and($legacyQuiz->selectedQuestionCount())->toBe(13);

    $component->assertSee(__('ui.quiz_question_count', ['count' => 16]))
        ->assertSee(__('ui.quiz_question_count', ['count' => 13]));
});

it('imports numbered choices without an explicit category and lets old quizzes opt into categories', function () {
    $user = User::factory()->create();
    $text = <<<'QUIZ'
Nama kuis: Tes impor
Tampil: 1
Nilai: 5

1. Konteks soal
Pertanyaan: Apa jawabannya?
Pilihan 1. Salah
Pilihan 2. Benar
Jawaban: 2
Pembahasan: Karena jawabannya benar.
QUIZ;

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->set('extractedText', $text)
        ->set('pastingText', true)
        ->call('parseExtractedText')
        ->assertHasNoErrors()
        ->assertSet('advancedQuizImport', true)
        ->assertSet('advancedCategories.0.name', 'Umum')
        ->assertSet('advancedCategories.0.questions.0.answers', ['2'])
        ->assertSet('advancedCategories.0.questions.0.points', '5');

    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => 'Kuis lama',
        'description' => null,
        'duration_minutes' => 30,
        'questions' => [[
            'prompt' => 'Soal lama?', 'choices' => ['A' => 'Salah', 'B' => 'Benar'],
            'answers' => ['B'], 'explanation' => 'Pembahasan lama.',
        ]],
    ]);

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('editQuiz', $quiz->id)
        ->call('convertLegacyQuizToCategorized')
        ->assertSet('advancedQuizImport', true)
        ->assertSet('advancedCategories.0.questions.0.choices', ['1' => 'Salah', '2' => 'Benar'])
        ->assertSet('advancedCategories.0.questions.0.answers', ['2'])
        ->call('addAdvancedCategory')
        ->call('moveAdvancedQuestion', 0, 0, 1)
        ->assertSet('advancedCategories.1.questions.0.answers', ['2'])
        ->set('advancedCategories.1.name', 'TWK')
        ->set('advancedSettings.immediate_correction', true)
        ->call('saveQuiz')
        ->assertHasNoErrors();

    $quiz->refresh();
    expect($quiz->settings['categorized'])->toBeTrue()
        ->and($quiz->question_bank[1]['name'])->toBe('TWK')
        ->and($quiz->question_bank[1]['questions'][0]['answers'])->toBe(['2'])
        ->and($quiz->question_bank[1]['questions'][0]['explanation'])->toBe('Pembahasan lama.');
});

it('updates imported source text only when explicitly requested after preview edits', function () {
    $user = User::factory()->create();
    $text = <<<'QUIZ'
Nama kuis: Sinkronisasi preview
Kategori: TWK
1. Bacaan.
Pertanyaan: Soal awal?
Pilihan 1. A
Pilihan 2. B
Jawaban: 1
QUIZ;

    $component = Livewire::actingAs($user)->test(QuizLibrary::class);
    $notificationCount = DB::table('notifications')->where('notifiable_id', $user->id)->count();

    $component
        ->call('startTextImport')
        ->set('extractedText', $text)
        ->call('parseExtractedText')
        ->assertDispatched('app-toast', message: __('ui.quiz_preview_reextracted'))
        ->set('advancedCategories.0.questions.0.prompt', "Bacaan revisi.\nSoal diubah?");

    expect($component->get('extractedText'))->toBe($text);

    $component->call('syncExtractedTextFromAdvancedQuiz')
        ->assertDispatched('app-toast', message: __('ui.quiz_source_text_updated'))
        ->assertDispatched('app-toast', message: __('ui.quiz_updating_source_text'), type: 'loading', duration: 0, key: 'quiz-text-operation', minDuration: 600);
    expect(DB::table('notifications')->where('notifiable_id', $user->id)->count())->toBe($notificationCount);

    expect($component->get('extractedText'))
        ->toContain('Soal diubah?')
        ->toContain('Samakan label pilihan: Ya');

    expect((new QuizTextParser)->parseCategorized($component->get('extractedText'))['categories'][0]['questions'][0]['prompt'])
        ->toBe("Bacaan revisi.\nSoal diubah?");

    $component->call('addAdvancedChoice', 0, 0)
        ->set('advancedCategories.0.questions.0.choices.3', 'C')
        ->call('removeAdvancedChoice', 0, 0, '2')
        ->call('addAdvancedQuestion', 0)
        ->assertSet('advancedCategories.0.questions', fn (array $questions): bool => count($questions) === 2)
        ->call('removeAdvancedQuestion', 0, 1)
        ->call('addAdvancedCategory')
        ->assertSet('advancedCategories', fn (array $categories): bool => count($categories) === 2)
        ->assertSet('extractedText', fn (string $source): bool => substr_count($source, 'Kategori:') === 1)
        ->call('syncExtractedTextFromAdvancedQuiz')
        ->assertSet('extractedText', fn (string $source): bool => substr_count($source, 'Kategori:') === 2 && str_contains($source, 'Pilihan 3. C'))
        ->call('removeAdvancedCategory', 1)
        ->assertSet('extractedText', fn (string $source): bool => substr_count($source, 'Kategori:') === 2)
        ->call('syncExtractedTextFromAdvancedQuiz')
        ->assertSet('extractedText', fn (string $source): bool => substr_count($source, 'Kategori:') === 1);
});

it('applies global, category, and question choice-label inheritance in that order', function () {
    $user = User::factory()->create();
    $parsed = (new QuizTextParser)->parseCategorized(<<<'QUIZ'
Nama kuis: Label bertingkat
Samakan label pilihan: Tidak
Label pilihan: ABC
Kategori: TWK
Label pilihan kategori: 123
1.
Pertanyaan: Ikuti label kategori?
Pilihan 1. A
Pilihan 2. B
Jawaban: 1
2.
Pertanyaan: Ikuti label soal?
Label pilihan soal: abc
Pilihan 1. C
Pilihan 2. D
Jawaban: 2
Kategori: TIU
1.
Pertanyaan: Ikuti global?
Pilihan 1. E
Pilihan 2. F
Jawaban: 1
QUIZ);
    $flatQuestions = [];
    foreach ($parsed['categories'] as $categoryIndex => $category) {
        foreach ($category['questions'] as $question) {
            $flatQuestions[] = $question + ['category' => $category['name'], 'category_index' => $categoryIndex];
        }
    }
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => $parsed['title'],
        'duration_minutes' => 30,
        'questions' => $flatQuestions,
        'settings' => $parsed['settings'],
        'categories' => $parsed['categories'],
        'question_bank' => $parsed['categories'],
    ]);

    $component = Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz');
    $questions = $component->get('attemptQuestions');

    expect(array_column($questions[0]['choices'], 'label'))->toBe(['1', '2'])
        ->and(array_column($questions[1]['choices'], 'label'))->toBe(['a', 'b'])
        ->and(array_column($questions[2]['choices'], 'label'))->toBe(['A', 'B']);
});

it('allows categorized answers to be changed until final submission without early correction', function () {
    $user = User::factory()->create();
    $parsed = (new QuizTextParser)->parseCategorized(<<<'QUIZ'
Nama kuis: Kuis bebas
Koreksi langsung: Tidak
Koreksi akhir: Tidak
Kategori: Umum
1. Konteks satu
Pertanyaan: Soal pertama?
Pilihan 1. A
Pilihan 2. B
Jawaban: 1
2. Konteks dua
Pertanyaan: Soal kedua?
Pilihan 1. A
Pilihan 2. B
Jawaban: 2
QUIZ);
    $questions = [];
    foreach ($parsed['categories'] as $categoryIndex => $category) {
        foreach ($category['questions'] as $question) {
            $questions[] = $question + ['category' => $category['name'], 'category_index' => $categoryIndex];
        }
    }
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => $parsed['title'],
        'duration_minutes' => $parsed['duration_minutes'],
        'questions' => $questions,
        'settings' => $parsed['settings'],
        'categories' => array_map(static fn (array $category): array => [
            'name' => $category['name'], 'index' => $category['index'], 'show_count' => $category['show_count'],
            'points_mode' => $category['points_mode'], 'points_value' => $category['points_value'],
        ], $parsed['categories']),
        'question_bank' => $parsed['categories'],
    ]);

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->assertSee(__('ui.quiz_next'))
        ->assertSee('M5 12h14m-7-7 7 7-7 7', false)
        ->set('selectedAnswer', '2')
        ->assertDontSee(__('ui.quiz_correct'))
        ->call('nextQuestion')
        ->assertSet('activeQuestionIndex', 1)
        ->assertSee(__('ui.quiz_previous'))
        ->assertSee('M19 12H5m7 7-7-7 7-7', false)
        ->set('selectedAnswer', '1')
        ->call('previousQuestion')
        ->assertSet('activeQuestionIndex', 0)
        ->assertSet('selectedAnswer', '2')
        ->set('selectedAnswer', '1')
        ->call('nextQuestion')
        ->set('selectedAnswer', '2')
        ->call('nextQuestion')
        ->assertSet('quizFinished', true)
        ->assertSee('2.00 / 2.00')
        ->assertDontSee(__('ui.quiz_answer_review'));
});

it('keeps old text-import format on the sequential legacy path', function () {
    $user = User::factory()->create();
    $oldText = <<<'QUIZ'
Nama kuis: Kuis lama
Deskripsi kuis: Format lama
Waktu pengerjaan (menit): 30

1. Pertanyaan lama?
A. Salah
B. Benar
Jawaban: B
Pembahasan: Tetap sama.
QUIZ;

    $component = Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startTextImport')
        ->set('extractedText', $oldText)
        ->call('parseExtractedText')
        ->assertSet('advancedQuizImport', false)
        ->assertSet('questions.0.answers', ['B'])
        ->call('saveQuiz');
    $quiz = Quiz::query()->where('title', 'Kuis lama')->firstOrFail();

    $component->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->set('selectedAnswer', 'B')
        ->call('submitAnswer')
        ->assertSet('score', 1)
        ->assertSee('Benar')
        ->call('nextQuestion')
        ->assertSet('quizFinished', true)
        ->assertSee('1 / 1');
});

it('samples categorized questions per attempt and checks answers by original choice IDs after shuffling', function () {
    $user = User::factory()->create();
    $parsed = (new QuizTextParser)->parseCategorized(<<<'QUIZ'
Nama kuis: Kuis acak
Acak soal: Ya
Acak pilihan: Ya
Label pilihan: ABC
Koreksi langsung: Ya
Koreksi akhir: Tidak
Tampil: 2
Kategori: TWK
1. Konteks satu
Pertanyaan: Soal acak satu?
Pilihan 1. A
Pilihan 2. B
Pilihan 3. C
Jawaban: 3
2. Konteks dua
Pertanyaan: Soal acak dua?
Pilihan 1. A
Pilihan 2. B
Pilihan 3. C
Jawaban: 2
3. Konteks tiga
Pertanyaan: Soal acak tiga?
Pilihan 1. A
Pilihan 2. B
Pilihan 3. C
Jawaban: 1
4. Konteks empat
Pertanyaan: Soal acak empat?
Pilihan 1. A
Pilihan 2. B
Pilihan 3. C
Jawaban: 3
QUIZ);
    $questions = [];
    foreach ($parsed['categories'] as $categoryIndex => $category) {
        foreach ($category['questions'] as $question) {
            $questions[] = $question + ['category' => $category['name'], 'category_index' => $categoryIndex];
        }
    }
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => $parsed['title'],
        'duration_minutes' => $parsed['duration_minutes'],
        'questions' => $questions,
        'settings' => $parsed['settings'],
        'categories' => array_map(static fn (array $category): array => [
            'name' => $category['name'], 'index' => $category['index'], 'show_count' => $category['show_count'],
            'points_mode' => $category['points_mode'], 'points_value' => $category['points_value'],
        ], $parsed['categories']),
        'question_bank' => $parsed['categories'],
    ]);

    $component = Livewire::actingAs($user)->test(QuizLibrary::class);
    $sampledSets = [];
    foreach (range(1, 8) as $attemptNumber) {
        $component->call('startQuiz', $quiz->id)->call('beginQuiz');
        $attemptId = $component->get('activeAttemptId');
        $questionsForAttempt = $component->get('attemptQuestions');
        $snapshot = QuizAttempt::query()->findOrFail($attemptId)->result_snapshot;
        expect($questionsForAttempt)->toHaveCount(2)
            ->and(array_unique(array_column($questionsForAttempt, 'number')))->toHaveCount(2);
        $sampledSets[] = collect($questionsForAttempt)->pluck('number')->sort()->values()->all();

        foreach (array_values($snapshot['questions']) as $questionIndex => $question) {
            expect(array_column($question['choices'], 'label'))->toBe(['A', 'B', 'C']);
            $correctId = $question['correct_answers'][0];
            $answerCorrectly = $attemptNumber !== 1 || $questionIndex !== 0;
            $selectedId = $answerCorrectly
                ? $correctId
                : collect(array_column($question['choices'], 'id'))->first(fn (string $choiceId): bool => $choiceId !== $correctId);
            $component->set('selectedAnswer', $selectedId)
                ->call('submitAnswer')
                ->assertSet('lastAnswerCorrect', $answerCorrectly);
            if ($answerCorrectly) {
                $component->assertSee('data-answer-feedback="correct"', false)
                    ->assertDontSee('data-answer-feedback="incorrect"', false)
                    ->assertSee('quiz-choice-correct', false);
            } else {
                $component->assertSee('data-answer-feedback="incorrect"', false)
                    ->assertSee('data-answer-feedback="correct"', false)
                    ->assertSee('quiz-choice-incorrect', false)
                    ->assertSee('quiz-choice-correct', false);
            }
            if ($questionIndex < count($questionsForAttempt) - 1) {
                $component->call('nextQuestion');
            } else {
                $component->call('nextQuestion')->assertSet('quizFinished', true);
            }
        }
        $component->call('backToLibrary');
    }

    expect(collect($sampledSets)->unique()->count())->toBeGreaterThan(1);
});

it('applies a category question limit stored as a string when starting an attempt', function () {
    $user = User::factory()->create();
    $parsed = (new QuizTextParser)->parseCategorized(<<<'QUIZ'
Nama kuis: Batas kategori
Acak soal: Tidak
Koreksi langsung: Tidak
Koreksi akhir: Ya
Tampil: 1
Nilai: set
Kategori: TWK
1. Konteks pertama
Pertanyaan: Soal pertama?
Nilai: 2
Pilihan 1. A
Jawaban: 1
2. Konteks kedua
Pertanyaan: Soal kedua?
Nilai: 7
Pilihan 1. B
Jawaban: 1
QUIZ);
    $category = $parsed['categories'][0];
    $category['show_count'] = '1';
    $category['points_mode'] = 'set';
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => $parsed['title'],
        'duration_minutes' => $parsed['duration_minutes'],
        'questions' => [],
        'settings' => $parsed['settings'],
        'categories' => [['name' => 'TWK', 'show_count' => '1', 'points_mode' => 'set', 'points_value' => null]],
        'question_bank' => [$category],
    ]);

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->assertCount('attemptQuestions', 1)
        ->set('selectedAnswer', '1')
        ->call('submitAnswer')
        ->call('nextQuestion')
        ->assertSet('quizFinished', true)
        ->assertSet('maxScorePointsHundredths', 200)
        ->assertSet('categoryScores.0.max', 200)
        ->assertSee('2.00 / 2.00');

    $attempt = QuizAttempt::query()->where('quiz_id', $quiz->id)->firstOrFail();
    expect($attempt->total_questions)->toBe(1)
        ->and((float) $attempt->max_score_points)->toBe(2.0)
        ->and($attempt->result_snapshot['category_scores'][0]['max'])->toBe('2.00');
});

it('requires categorized questions to be answered before finishing and awards only fully correct points', function () {
    $user = User::factory()->create();
    $parsed = (new QuizTextParser)->parseCategorized(<<<'QUIZ'
Nama kuis: Penilaian campuran
Koreksi langsung: Tidak
Koreksi akhir: Ya
Nilai: 2
Kategori: Campuran
1. Satu
Pertanyaan: Pilih satu jawaban benar?
Pilihan 1. A
Pilihan 2. B
Jawaban: 1
2. Dua
Pertanyaan: Pilih dua jawaban benar?
Pilihan 1. A
Pilihan 2. B
Pilihan 3. C
Jawaban: 1,3
3. Tiga
Pertanyaan: Soal dibiarkan kosong?
Pilihan 1. A
Pilihan 2. B
Jawaban: 2
QUIZ);
    $questions = [];
    foreach ($parsed['categories'] as $categoryIndex => $category) {
        foreach ($category['questions'] as $question) {
            $questions[] = $question + ['category' => $category['name'], 'category_index' => $categoryIndex];
        }
    }
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => $parsed['title'],
        'duration_minutes' => 30,
        'questions' => $questions,
        'settings' => $parsed['settings'],
        'categories' => [['name' => 'Campuran', 'index' => 0, 'show_count' => null, 'points_mode' => 'fixed', 'points_value' => '2']],
        'question_bank' => $parsed['categories'],
    ]);

    $component = Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->set('selectedAnswer', '1')
        ->call('nextQuestion')
        ->assertSet('activeQuestionIndex', 1)
        ->set('selectedAnswers', ['1'])
        ->call('nextQuestion')
        ->assertSet('activeQuestionIndex', 2)
        ->call('nextQuestion')
        ->assertSet('quizFinished', false)
        ->assertSet('activeQuestionIndex', 2)
        ->assertSet('showQuestionReviewPrompt', true)
        ->call('continueQuestionReview')
        ->set('selectedAnswer', '1')
        ->call('nextQuestion')
        ->assertSet('quizFinished', true)
        ->assertSee('2.00 / 6.00')
        ->assertSee('Pilih dua jawaban benar?')
        ->assertSee(__('ui.quiz_wrong'));

    $attempt = QuizAttempt::query()->where('quiz_id', $quiz->id)->where('user_id', $user->id)->firstOrFail();
    expect($attempt->score)->toBe(1)
        ->and((float) $attempt->score_points)->toBe(2.0)
        ->and((float) $attempt->max_score_points)->toBe(6.0)
        ->and($attempt->result_snapshot['questions'][1]['is_correct'])->toBeFalse()
        ->and($attempt->result_snapshot['questions'][1]['points_earned'])->toBe('0')
        ->and($attempt->result_snapshot['questions'][2]['selected_answers'])->toBe(['1'])
        ->and($attempt->result_snapshot['questions'][2]['points_earned'])->toBe('0');
});

it('awards points by each correctly selected choice in a categorized question', function () {
    $user = User::factory()->create();
    $parsed = (new QuizTextParser)->parseCategorized(<<<'QUIZ'
Nama kuis: Poin tiap pilihan
Koreksi langsung: Tidak
Koreksi akhir: Ya
Nilai: set
Kategori: Umum
1. Pilih pilihan berbobot
Pertanyaan: Pilih jawaban?
Nilai: 1=1.5;2=3;3=0
Mode jawaban: multi
Pilihan 1. A
Pilihan 2. B
Pilihan 3. C
2. Nilai normal
Pertanyaan: Soal dengan satu nilai?
Nilai: 1=2;2=7
Mode jawaban: satu
Pilihan 1. C
Pilihan 2. D
QUIZ);
    $category = $parsed['categories'][0];
    $question = $category['questions'][0] + ['category' => $category['name'], 'category_index' => 0];
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => $parsed['title'],
        'duration_minutes' => 30,
        'questions' => [$question],
        'settings' => $parsed['settings'],
        'categories' => [['name' => 'Umum', 'index' => 0, 'show_count' => null, 'points_mode' => 'set', 'points_value' => null]],
        'question_bank' => $parsed['categories'],
    ]);

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->set('selectedAnswers', ['1'])
        ->call('nextQuestion')
        ->assertSet('activeQuestionIndex', 1)
        ->set('selectedAnswer', '2')
        ->call('nextQuestion')
        ->assertSet('quizFinished', true)
        ->assertSee('8.50 / 11.50')
        ->assertSee('B, A');

    $attempt = QuizAttempt::query()->where('quiz_id', $quiz->id)->firstOrFail();
    expect((float) $attempt->score_points)->toBe(8.5)
        ->and((float) $attempt->max_score_points)->toBe(11.5)
        ->and($attempt->result_snapshot['questions'][0]['points_earned'])->toBe('1.50')
        ->and($attempt->result_snapshot['questions'][0]['correct_answers'])->toBe(['2', '1'])
        ->and($attempt->result_snapshot['questions'][0]['correct_answers'])->not->toContain('3')
        ->and($attempt->result_snapshot['questions'][1]['points'])->toBe('7')
        ->and($attempt->result_snapshot['questions'][1]['multiple'])->toBeFalse()
        ->and($attempt->result_snapshot['questions'][1]['is_correct'])->toBeTrue();
});

it('submits the categorized attempt when its server timer expires', function () {
    $user = User::factory()->create();
    $parsed = (new QuizTextParser)->parseCategorized(<<<'QUIZ'
Nama kuis: Kuis bertimer
Waktu pengerjaan (menit): 1
Nilai: 4
Kategori: Umum
1. Konteks
Pertanyaan: Jawaban sebelum waktu habis?
Pilihan 1. A
Pilihan 2. B
Jawaban: 2
QUIZ);
    $questions = [];
    foreach ($parsed['categories'] as $categoryIndex => $category) {
        foreach ($category['questions'] as $question) {
            $questions[] = $question + ['category' => $category['name'], 'category_index' => $categoryIndex];
        }
    }
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => $parsed['title'],
        'duration_minutes' => 1,
        'questions' => $questions,
        'settings' => $parsed['settings'],
        'categories' => [['name' => 'Umum', 'index' => 0, 'show_count' => null, 'points_mode' => 'fixed', 'points_value' => '4']],
        'question_bank' => $parsed['categories'],
    ]);

    $component = Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->set('selectedAnswer', '2');

    $this->travel(61)->seconds();

    $component->call('expireQuiz')
        ->assertSet('quizFinished', true)
        ->assertSee('4.00 / 4.00');

    expect(QuizAttempt::query()->where('quiz_id', $quiz->id)->value('status'))->toBe('completed')
        ->and((float) QuizAttempt::query()->where('quiz_id', $quiz->id)->value('score_points'))->toBe(4.0);
});
