<?php

use App\Livewire\Quiz as QuizLibrary;
use App\Models\Quiz;
use App\Models\User;
use Livewire\Livewire;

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
        ->set('quizCreatorFilter', 'mine')
        ->assertSee('My own quiz')
        ->assertDontSee('Open quiz');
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

    $component = Livewire::actingAs($user)->test(QuizLibrary::class)
        ->call('newQuiz')
        ->set('title', 'Kreativitas')
        ->set('durationMinutes', 30)
        ->set('questions.0.prompt', $prompt)
        ->set('questions.0.choices', ['A' => 'Pilihan A', 'B' => 'Pilihan B'])
        ->set('questions.0.answers', ['B'])
        ->call('saveQuiz')
        ->assertHasNoErrors();

    $quiz = Quiz::query()->where('user_id', $user->id)->where('title', 'Kreativitas')->firstOrFail();
    expect($quiz->questions[0]['prompt'])->toBe($prompt);

    $component->call('startQuiz', $quiz->id)
        ->assertSee('whitespace-pre-line break-words')
        ->assertSee('(1) Kreativitas merupakan sumber daya yang tidak terbatas dan inklusif.')
        ->assertSee('(2) Tidak terbatas karena semakin dimanfaatkan, kreativitas tidak akan habis.');
});
