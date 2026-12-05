<?php

use App\Livewire\Quiz as QuizLibrary;
use App\Models\Quiz;
use App\Models\QuizTeam;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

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
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 10, 'total' => 12]))
        ->assertDontSee('Halaman ')
        ->call('nextPage', 'allPage')
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 12, 'total' => 12]))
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
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 3, 'total' => 7]))
        ->assertSeeHtml('sticky bottom-[96px] z-30')
        ->assertSeeHtml('wire:click="nextPopularPage"')
        ->assertSeeHtml('wire:target="nextPopularPage"');

    $component->call('nextPopularPage')
        ->assertSee('Kuis populer 4')
        ->assertSee('Kuis populer 3')
        ->assertSee('Kuis populer 2')
        ->assertDontSee('Kuis populer 5')
        ->assertDontSee('Kuis populer 1')
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 6, 'total' => 7]));

    $component->call('nextPopularPage')
        ->assertSee('Kuis populer 1')
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 7, 'total' => 7]))
        ->assertSet('paginators.popularPage', 3)
        ->call('nextPopularPage')
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 7, 'total' => 7]))
        ->assertSet('paginators.popularPage', 3)
        ->set('paginators.popularPage', 9)
        ->assertSet('paginators.popularPage', 3)
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 7, 'total' => 7]));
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
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 12, 'total' => 12]));

    $component->set('quizSearch', 'Kuis nomor')
        ->set('paginators.searchPage', 99)
        ->assertSet('paginators.searchPage', 2)
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 12, 'total' => 12]));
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
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 1, 'total' => 5]))
        ->assertDontSee('Halaman ')
        ->assertSeeHtml('sticky bottom-[96px] z-30')
        ->assertSeeHtml('wire:click="gotoPage(1, \'ownPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(2, \'ownPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(3, \'ownPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(5, \'ownPage\')"')
        ->assertSeeHtml('&hellip;')
        ->assertDontSeeHtml('wire:click="gotoPage(4, \'ownPage\')"')
        ->assertSee(__('ui.quiz_view_all'));

    $component->call('nextPage', 'ownPage')
        ->assertSee('Kuis saya 4')
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 2, 'total' => 5]))
        ->assertDontSee('Halaman ')
        ->assertSeeHtml('wire:click="gotoPage(1, \'ownPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(2, \'ownPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(3, \'ownPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(5, \'ownPage\')"')
        ->assertSeeHtml('&hellip;')
        ->assertDontSeeHtml('wire:click="gotoPage(4, \'ownPage\')"')
        ->call('gotoPage', 3, 'ownPage')
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 3, 'total' => 5]))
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
        ->assertSeeHtml('compact ? \'text-[15px]\' : \'text-base\'')
        ->assertSeeHtml('line-clamp-2')
        ->assertSeeHtml('x-on:click="descriptionExpanded = !descriptionExpanded; titleExpanded = descriptionExpanded"')
        ->assertDontSeeHtml('x-show="hasOverflow"')
        ->assertSee('Deskripsi kuis yang bisa dibuka.');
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
        ->assertSeeHtml('x-show="open" x-cloak role="menu"')
        ->assertSeeHtml('wire:click="editQuiz('.$quiz->id.')" role="menuitem"')
        ->assertSeeHtml('wire:click="deleteQuiz('.$quiz->id.')"');
});

it('places the quiz ranking back button at the left side of the card header', function () {
    $owner = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Kuis peringkat',
        'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
    ]);

    Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->call('showQuizRanking', $quiz->id)
        ->assertSeeHtml('wire:click="backToLibrary" title="Kembali" aria-label="Kembali" class="grid size-10 shrink-0')
        ->assertDontSeeHtml('mx-auto grid size-11 place-items-center rounded-xl bg-light text-dark');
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
        ->assertSee('1 menit 23 detik')
        ->assertSee('100%')
        ->assertSee('30 menit')
        ->assertSeeHtml('wire:click="backToLibrary" title="Kembali" aria-label="Kembali" class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"')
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
        ->assertSeeHtml('wire:click="backToLibrary" title="Kembali" aria-label="Kembali" class="grid size-10 shrink-0')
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
        ->assertSee('fixed inset-0 z-[60] flex items-center justify-center bg-black/50 px-6 py-4', false)
        ->assertSee('mx-auto max-h-[calc(100dvh-2rem)] w-full max-w-[430px] space-y-4 overflow-y-auto rounded-3xl bg-white p-5 shadow-2xl', false)
        ->assertSee('border border-dark/10 bg-white p-3', false)
        ->assertSee('text-dark/75', false)
        ->assertDontSee($prompt);

    expect(DB::table('quiz_participants')->where('quiz_id', $quiz->id)->where('user_id', $user->id)->count())->toBe(0);

    $component->call('beginQuiz')
        ->assertSet('pendingQuizId', null)
        ->assertNotSet('quizStartedAt', null)
        ->assertSee('whitespace-pre-line break-words')
        ->assertSee('(1) Kreativitas merupakan sumber daya yang tidak terbatas dan inklusif.')
        ->assertSee('(2) Tidak terbatas karena semakin dimanfaatkan, kreativitas tidak akan habis.');

    expect(DB::table('quiz_participants')->where('quiz_id', $quiz->id)->where('user_id', $user->id)->count())->toBe(1);
});

it('can cancel a quiz summary without starting the quiz', function () {
    $user = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => 'Kuis untuk dibatalkan',
        'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
    ]);

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('startQuiz', $quiz->id)
        ->assertSee(__('ui.quiz_intro_title'))
        ->call('cancelQuizIntro')
        ->assertSet('pendingQuizId', null)
        ->assertDontSee(__('ui.quiz_intro_title'));

    expect(DB::table('quiz_participants')->where('quiz_id', $quiz->id)->where('user_id', $user->id)->count())->toBe(0);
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
        ->assertSee('fixed inset-0 z-[60] flex items-center justify-center bg-black/50 px-6 py-4', false)
        ->assertSee('mx-auto max-h-[calc(100dvh-2rem)] w-full max-w-[430px] space-y-4 overflow-y-auto rounded-3xl bg-white p-5 shadow-2xl', false)
        ->assertSee('text-dark/75', false)
        ->assertSee(__('ui.quiz_team_active_banner'))
        ->assertSee('Tim aktif')
        ->assertSee(__('ui.quiz_team_enter'))
        ->assertSeeHtml('fixed bottom-[100px]')
        ->assertSeeHtml('class="h-24 shrink-0" aria-hidden="true"')
        ->assertSeeHtml('class="grid min-h-11 min-w-0 flex-1 place-items-center rounded-xl bg-main px-4 text-center text-sm font-semibold text-on-main"')
        ->assertSee(__('ui.quiz_team_see_active'));
});
