<?php

use App\Livewire\Quiz\Quiz as QuizLibrary;
use App\Models\Quiz;
use App\Models\QuizImage;
use App\Models\User;
use App\Support\Quiz\QuizTextFormatter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

it('stores compressed webp images for every quiz text field and serves them to signed-in users', function () {
    Storage::fake('local');
    $owner = User::factory()->create();
    $webp = base64_decode('UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEAAUAmJaQAA3AA/v89WAAAAA==', true);
    $upload = fn () => UploadedFile::fake()->createWithContent('quiz-image.webp', $webp);

    $component = Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->call('newQuiz')
        ->assertSee('wire:ignore wire:key="quiz-image-question-0-prompt-', false)
        ->set('title', 'Kuis bergambar')
        ->set('questions.0.prompt', 'Apa ini? @gambar')
        ->set('questions.0.choices.A', 'Gambar @gambar')
        ->set('questions.0.choices.B', 'Opsi biasa')
        ->set('questions.0.choices.C', 'Opsi C')
        ->set('questions.0.choices.D', 'Opsi D')
        ->set('questions.0.answers', ['A'])
        ->set('questions.0.explanation', 'Lihat @gambar')
        ->set('quizImageUploads.questions.0.prompt.0', $upload())
        ->set('quizImageUploads.questions.0.choices.A.0', $upload())
        ->set('quizImageUploads.questions.0.explanation.0', $upload())
        ->call('saveQuiz')
        ->assertHasNoErrors();

    $quiz = Quiz::query()->where('title', 'Kuis bergambar')->firstOrFail();
    $question = $quiz->questions[0];
    expect($question['_images']['prompt'])->toHaveCount(1)
        ->and($question['_images']['choices']['A'])->toHaveCount(1)
        ->and($question['_images']['explanation'])->toHaveCount(1)
        ->and(QuizImage::query()->where('quiz_id', $quiz->id)->count())->toBe(3);

    foreach ([$question['_images']['prompt'][0], $question['_images']['choices']['A'][0], $question['_images']['explanation'][0]] as $imageId) {
        $image = QuizImage::query()->findOrFail($imageId);
        Storage::disk('local')->assertExists($image->path);
        $this->get(route('quiz.image.show', ['uuid' => $imageId]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    $component->call('editQuiz', $quiz->id)
        ->assertSet('questions.0._images.prompt', $question['_images']['prompt'])
        ->call('saveQuiz')
        ->assertHasNoErrors();

    $component->call('startQuiz', $quiz->id)
        ->call('beginQuiz')
        ->assertSee('class="quiz-inline-image"', false);
});

it('saves per-token images from the categorized quiz editor', function () {
    Storage::fake('local');
    $owner = User::factory()->create();
    $webp = base64_decode('UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEAAUAmJaQAA3AA/v89WAAAAA==', true);

    Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->call('newCategorizedQuiz')
        ->assertSee('wire:ignore wire:key="quiz-image-category-0-question-0-prompt-', false)
        ->set('title', 'Kuis kategori bergambar')
        ->set('advancedCategories.0.questions.0.prompt', 'Pertanyaan @gambar')
        ->set('advancedCategories.0.questions.0.choices.1', 'Jawaban @gambar')
        ->set('advancedCategories.0.questions.0.choices.2', 'Pilihan biasa')
        ->set('advancedCategories.0.questions.0.answers', ['1'])
        ->set('advancedCategories.0.questions.0.explanation', 'Pembahasan @gambar')
        ->set('quizImageUploads.advancedCategories.0.questions.0.prompt.0', UploadedFile::fake()->createWithContent('prompt.webp', $webp))
        ->set('quizImageUploads.advancedCategories.0.questions.0.choices.1.0', UploadedFile::fake()->createWithContent('choice.webp', $webp))
        ->set('quizImageUploads.advancedCategories.0.questions.0.explanation.0', UploadedFile::fake()->createWithContent('explanation.webp', $webp))
        ->call('saveQuiz')
        ->assertHasNoErrors();

    $quiz = Quiz::query()->where('title', 'Kuis kategori bergambar')->firstOrFail();
    expect($quiz->question_bank[0]['questions'][0]['_images']['prompt'])->toHaveCount(1)
        ->and($quiz->question_bank[0]['questions'][0]['_images']['choices']['1'])->toHaveCount(1)
        ->and($quiz->question_bank[0]['questions'][0]['_images']['explanation'])->toHaveCount(1);
});

it('requires one uploaded image for each image token when saving a quiz', function () {
    $owner = User::factory()->create();

    Livewire::actingAs($owner)->test(QuizLibrary::class)
        ->call('newQuiz')
        ->set('title', 'Token tanpa gambar')
        ->set('questions.0.prompt', 'Apa ini? @gambar')
        ->set('questions.0.choices.A', 'Jawaban')
        ->set('questions.0.choices.B', 'Opsi B')
        ->set('questions.0.choices.C', 'Opsi C')
        ->set('questions.0.choices.D', 'Opsi D')
        ->set('questions.0.answers', ['A'])
        ->call('saveQuiz')
        ->assertDispatched('app-toast', message: __('ui.quiz_image_missing'), type: 'error');

    expect(Quiz::query()->where('title', 'Token tanpa gambar')->exists())->toBeFalse();
});

it('renders multiple image tokens in order as inline images', function () {
    $firstId = '794ef271-e6a5-4603-a2ca-37d043547f0f';
    $secondId = 'ab330e77-c2f3-43f8-aa19-b5ca03abcad3';
    $html = (string) QuizTextFormatter::render('Before @gambar and @gambar after', null, [$firstId, $secondId]);

    expect(substr_count($html, 'class="quiz-inline-image"'))->toBe(2)
        ->and($html)->toContain(route('quiz.image.show', ['uuid' => $firstId]))
        ->and($html)->toContain(route('quiz.image.show', ['uuid' => $secondId]))
        ->and($html)->not->toContain('@gambar');
});

it('does not expose private quiz images to guests', function () {
    $user = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $user->id,
        'title' => 'Kuis gambar privat',
        'questions' => [],
    ]);
    $image = QuizImage::query()->create([
        'id' => (string) Str::uuid(),
        'quiz_id' => $quiz->id,
        'path' => 'quiz-images/private.webp',
    ]);
    Storage::disk('local')->put($image->path, base64_decode('UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEAAUAmJaQAA3AA/v89WAAAAA==', true));

    $this->get(route('quiz.image.show', ['uuid' => $image->id]))->assertRedirect(route('login'));
});
