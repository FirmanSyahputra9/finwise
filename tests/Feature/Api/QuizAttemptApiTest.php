<?php

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizImage;
use App\Models\QuizRoom;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

it('starts a solo attempt with a safe first question and records unique participation', function () {
    $user = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => User::factory()->create()->id,
        'title' => 'Kuis Solo',
        'duration_minutes' => 20,
        'questions' => [[
            'prompt' => 'Pertanyaan privat?',
            'choices' => ['A' => 'Opsi A', 'B' => 'Opsi B'],
            'answer' => 'B',
            'explanation' => 'Pembahasan privat',
        ]],
    ]);

    $this->postJson('/api/v1/quizzes/'.$quiz->id.'/attempts')->assertUnauthorized();
    $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/quizzes/'.$quiz->id.'/attempts');
    $response->assertCreated()->assertJsonPath('data.quiz_id', $quiz->id)
        ->assertJsonPath('data.status', 'in_progress')
        ->assertJsonPath('data.duration_minutes', 20)
        ->assertJsonPath('data.total_questions', 1)
        ->assertJsonPath('data.question.prompt', 'Pertanyaan privat?')
        ->assertJsonPath('data.question.choices.1.id', 'B');
    expect(json_encode($response->json(), JSON_THROW_ON_ERROR))
        ->not->toContain('correct_answers')
        ->not->toContain('Pembahasan privat');

    $attempt = QuizAttempt::query()->findOrFail($response->json('data.attempt_id'));
    expect($attempt->result_snapshot['questions'][0]['correct_answers'])->toBe(['B'])
        ->and(DB::table('quiz_participants')->where('quiz_id', $quiz->id)->where('user_id', $user->id)->count())->toBe(1);
    $this->postJson('/api/v1/quizzes/'.$quiz->id.'/attempts')->assertCreated();
    expect(DB::table('quiz_participants')->where('quiz_id', $quiz->id)->where('user_id', $user->id)->count())->toBe(1)
        ->and(QuizAttempt::query()->where('quiz_id', $quiz->id)->where('user_id', $user->id)->count())->toBe(2);
});

it('starts categorized solo attempts from selected bank questions without exposing answer data', function () {
    $user = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => User::factory()->create()->id,
        'title' => 'Kuis Kategori',
        'duration_minutes' => 15,
        'settings' => ['categorized' => true, 'randomize_questions' => false, 'randomize_choices' => false],
        'questions' => [],
        'categories' => [['name' => 'Umum', 'show_count' => 1]],
        'question_bank' => [[
            'name' => 'Umum',
            'show_count' => 1,
            'questions' => [
                ['number' => 1, 'prompt' => 'Terpilih?', 'choices' => ['1' => 'Salah', '2' => 'Benar'], 'answers' => ['2']],
                ['number' => 2, 'prompt' => 'Tidak terpilih?', 'choices' => ['1' => 'A'], 'answers' => ['1']],
            ],
        ]],
    ]);

    $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/quizzes/'.$quiz->id.'/attempts');
    $response->assertCreated()->assertJsonPath('data.total_questions', 1)
        ->assertJsonPath('data.question.category', 'Umum')
        ->assertJsonPath('data.question.number', 1)
        ->assertJsonPath('data.question.multiple', false);
    expect(json_encode($response->json(), JSON_THROW_ON_ERROR))
        ->toContain('Terpilih?')
        ->not->toContain('Tidak terpilih?')
        ->not->toContain('correct_answers');
});

it('rejects empty quizzes and serves referenced quiz images only through authenticated API routes', function () {
    Storage::fake('local');
    $owner = User::factory()->create();
    $viewer = User::factory()->create();
    $empty = Quiz::query()->create(['user_id' => $owner->id, 'title' => 'Kosong', 'questions' => []]);
    $this->actingAs($viewer, 'sanctum')->postJson('/api/v1/quizzes/'.$empty->id.'/attempts')->assertUnprocessable();

    $uuid = (string) Str::uuid();
    $quiz = Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Kuis Gambar',
        'questions' => [['prompt' => 'Apa?', 'choices' => ['A' => 'A'], 'answer' => 'A', '_images' => [$uuid]]],
    ]);
    $image = QuizImage::query()->create(['id' => $uuid, 'quiz_id' => $quiz->id, 'path' => 'quiz-images/'.$uuid.'.webp']);
    Storage::disk('local')->put($image->path, 'webp-bytes');
    $response = $this->postJson('/api/v1/quizzes/'.$quiz->id.'/attempts')->assertCreated();
    $imageUrl = $response->json('data.question.images.0.url');
    $this->app['auth']->forgetGuards();
    $this->get($imageUrl)->assertUnauthorized();
    $imageResponse = $this->actingAs($viewer, 'sanctum')->get($imageUrl)->assertOk()
        ->assertHeader('Content-Type', 'image/webp')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($imageResponse->headers->get('Cache-Control'))->toContain('private')->toContain('no-store');
});

it('serves an indexed question only to the attempt owner and reports server time remaining', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => User::factory()->create()->id,
        'title' => 'Dua Soal',
        'duration_minutes' => 5,
        'questions' => [
            ['prompt' => 'Pertama', 'choices' => ['A' => '1'], 'answer' => 'A'],
            ['prompt' => 'Kedua', 'choices' => ['B' => '2'], 'answer' => 'B'],
        ],
    ]);
    $attemptId = $this->actingAs($owner, 'sanctum')->postJson('/api/v1/quizzes/'.$quiz->id.'/attempts')
        ->assertCreated()->json('data.attempt_id');
    $this->getJson('/api/v1/quiz-attempts/'.$attemptId.'/questions/1')
        ->assertOk()->assertJsonPath('data.question_index', 1)
        ->assertJsonPath('data.question.prompt', 'Kedua')
        ->assertJsonPath('data.selected_answers', [])
        ->assertJsonPath('data.timer.mode', 'overall');
    $this->actingAs($other, 'sanctum')->getJson('/api/v1/quiz-attempts/'.$attemptId.'/questions/0')->assertNotFound();
    $this->actingAs($owner, 'sanctum')->getJson('/api/v1/quiz-attempts/'.$attemptId.'/questions/2')->assertNotFound();

    $this->travel(6)->minutes();
    $this->getJson('/api/v1/quiz-attempts/'.$attemptId.'/questions/0')
        ->assertOk()->assertJsonPath('data.timer.remaining_seconds', 0);
});

it('saves only available answer IDs for the attempt owner without returning correctness', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => User::factory()->create()->id,
        'title' => 'Simpan Jawaban',
        'duration_minutes' => 10,
        'questions' => [['prompt' => 'Pilih?', 'choices' => ['A' => 'Salah', 'B' => 'Benar'], 'answer' => 'B', 'explanation' => 'Rahasia']],
    ]);
    $attemptId = $this->actingAs($owner, 'sanctum')->postJson('/api/v1/quizzes/'.$quiz->id.'/attempts')
        ->assertCreated()->json('data.attempt_id');

    $response = $this->putJson('/api/v1/quiz-attempts/'.$attemptId.'/answers/0', ['answer_ids' => ['B']]);
    $response->assertOk()->assertJsonPath('data.selected_answers', ['B'])
        ->assertJsonMissingPath('data.is_correct')->assertJsonMissingPath('data.correct_answers');
    expect(QuizAttempt::query()->findOrFail($attemptId)->result_snapshot['questions'][0]['selected_answers'])->toBe(['B']);

    $this->putJson('/api/v1/quiz-attempts/'.$attemptId.'/answers/0', ['answer_ids' => ['not-a-choice']])->assertUnprocessable();
    $this->putJson('/api/v1/quiz-attempts/'.$attemptId.'/answers/0', ['answer_ids' => ['A', 'B']])->assertUnprocessable();
    $this->putJson('/api/v1/quiz-attempts/'.$attemptId.'/answers/0', ['answer_ids' => []])
        ->assertOk()->assertJsonPath('data.selected_answers', []);
    $this->actingAs($other, 'sanctum')->putJson('/api/v1/quiz-attempts/'.$attemptId.'/answers/0', ['answer_ids' => ['A']])->assertNotFound();
    $this->actingAs($owner, 'sanctum')->putJson('/api/v1/quiz-attempts/'.$attemptId.'/answers/1', ['answer_ids' => ['A']])->assertNotFound();

    $this->travel(11)->minutes();
    $this->putJson('/api/v1/quiz-attempts/'.$attemptId.'/answers/0', ['answer_ids' => ['A']])->assertStatus(410);
});

it('completes a legacy solo attempt with server-calculated score after every question is answered', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => User::factory()->create()->id,
        'title' => 'Selesai Kuis',
        'duration_minutes' => 30,
        'questions' => [
            ['prompt' => 'Satu?', 'choices' => ['A' => 'Benar', 'B' => 'Salah'], 'answer' => 'A'],
            ['prompt' => 'Dua?', 'choices' => ['A' => 'Salah', 'B' => 'Benar'], 'answer' => 'B'],
        ],
    ]);
    $attemptId = $this->actingAs($owner, 'sanctum')->postJson('/api/v1/quizzes/'.$quiz->id.'/attempts')
        ->assertCreated()->json('data.attempt_id');
    $this->putJson('/api/v1/quiz-attempts/'.$attemptId.'/answers/0', ['answer_ids' => ['A']])->assertOk();
    $this->actingAs($other, 'sanctum')->postJson('/api/v1/quiz-attempts/'.$attemptId.'/complete')->assertNotFound();
    $this->actingAs($owner, 'sanctum')->postJson('/api/v1/quiz-attempts/'.$attemptId.'/complete')->assertUnprocessable();
    $this->putJson('/api/v1/quiz-attempts/'.$attemptId.'/answers/1', ['answer_ids' => ['A']])->assertOk();

    $this->postJson('/api/v1/quiz-attempts/'.$attemptId.'/complete')->assertOk()
        ->assertJsonPath('data.status', 'completed')
        ->assertJsonPath('data.score', 1)
        ->assertJsonPath('data.total_questions', 2)
        ->assertJsonPath('data.score_points', '1.00')
        ->assertJsonPath('data.max_score_points', '2.00');
    expect(QuizAttempt::query()->findOrFail($attemptId)->status)->toBe('completed');
    $this->postJson('/api/v1/quiz-attempts/'.$attemptId.'/complete')->assertNotFound();
});

it('calculates categorized partial choice points on the server and completes unanswered questions after timeout', function () {
    $owner = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => User::factory()->create()->id,
        'title' => 'Poin Pilihan',
        'duration_minutes' => 30,
        'settings' => ['categorized' => true, 'randomize_questions' => false, 'randomize_choices' => false],
        'questions' => [],
        'categories' => [['name' => 'Kategori A', 'show_count' => 1]],
        'question_bank' => [[
            'name' => 'Kategori A',
            'show_count' => 1,
            'questions' => [[
                'number' => 1,
                'prompt' => 'Pilih benar?',
                'choices' => ['1' => 'Benar satu', '2' => 'Benar dua', '3' => 'Salah'],
                'answers' => ['1', '2'],
                'choice_points' => ['1' => '1.50', '2' => '3.00', '3' => '0'],
                'choice_selection_mode' => 'multiple',
            ]],
        ]],
    ]);
    $attemptId = $this->actingAs($owner, 'sanctum')->postJson('/api/v1/quizzes/'.$quiz->id.'/attempts')
        ->assertCreated()->json('data.attempt_id');
    $this->putJson('/api/v1/quiz-attempts/'.$attemptId.'/answers/0', ['answer_ids' => ['1', '2', '3']])->assertOk();
    $this->postJson('/api/v1/quiz-attempts/'.$attemptId.'/complete')->assertOk()
        ->assertJsonPath('data.score', 0)
        ->assertJsonPath('data.score_points', '4.50')
        ->assertJsonPath('data.max_score_points', '4.50')
        ->assertJsonPath('data.category_scores.0.category', 'Kategori A');

    $timedQuiz = Quiz::query()->create([
        'user_id' => $quiz->user_id,
        'title' => 'Waktu Habis',
        'duration_minutes' => 1,
        'questions' => [['prompt' => 'Kosong?', 'choices' => ['A' => 'A'], 'answer' => 'A']],
    ]);
    $timedAttemptId = $this->postJson('/api/v1/quizzes/'.$timedQuiz->id.'/attempts')->assertCreated()->json('data.attempt_id');
    $this->travel(2)->minutes();
    $this->postJson('/api/v1/quiz-attempts/'.$timedAttemptId.'/complete')->assertOk()
        ->assertJsonPath('data.score', 0)
        ->assertJsonPath('data.total_questions', 1);
});

it('lists only the token owner completed solo quiz history without exposing attempt snapshots', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $creator = User::factory()->create();
    $quiz = Quiz::query()->create(['user_id' => $creator->id, 'title' => 'Riwayat', 'questions' => []]);
    foreach (range(1, 21) as $index) {
        QuizAttempt::query()->create([
            'quiz_id' => $quiz->id,
            'user_id' => $owner->id,
            'score' => $index,
            'total_questions' => 25,
            'status' => 'completed',
            'result_snapshot' => ['secret' => 'JANGAN DIKIRIM'],
        ]);
    }
    QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'user_id' => $owner->id, 'score' => 0, 'total_questions' => 25, 'status' => 'in_progress']);
    QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'user_id' => $other->id, 'score' => 25, 'total_questions' => 25, 'status' => 'completed']);
    $room = QuizRoom::query()->create([
        'uuid' => (string) Str::uuid(),
        'quiz_id' => $quiz->id,
        'creator_id' => $creator->id,
        'name' => 'Room attempt',
        'starts_at' => now()->subMinute(),
        'ends_at' => now()->addHour(),
    ]);
    QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'quiz_room_id' => $room->id, 'user_id' => $owner->id, 'score' => 25, 'total_questions' => 25, 'status' => 'completed']);

    $this->getJson('/api/v1/quizzes/'.$quiz->id.'/attempts')->assertUnauthorized();
    $this->actingAs($owner, 'sanctum')->getJson('/api/v1/quizzes/'.$quiz->id.'/attempts')
        ->assertOk()->assertJsonCount(20, 'data')
        ->assertJsonPath('data.0.score', 21)
        ->assertJsonPath('meta.total', 21)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonMissing(['secret' => 'JANGAN DIKIRIM']);
    $this->getJson('/api/v1/quizzes/'.$quiz->id.'/attempts?page=99')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.page', 2);
    $this->getJson('/api/v1/quizzes/999999/attempts')->assertNotFound();
});

it('returns completed solo result details only when final correction is enabled', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $quiz = Quiz::query()->create(['user_id' => $owner->id, 'title' => 'Hasil koreksi', 'questions' => []]);
    $base = [
        'quiz_id' => $quiz->id,
        'user_id' => $owner->id,
        'score' => 1,
        'total_questions' => 1,
        'status' => 'completed',
        'score_points' => 2,
        'max_score_points' => 2,
        'duration_seconds' => 42,
    ];
    $snapshot = [
        'questions' => [[
            'prompt' => 'Mana yang benar?',
            'choices' => [['id' => 'A', 'label' => 'A', 'text' => 'Jawaban A']],
            'selected_answers' => ['A'],
            'correct_answers' => ['A'],
            'is_correct' => true,
            'points_earned' => '2.00',
            'explanation' => 'Pembahasan privat',
        ]],
        'score_points' => '2.00',
        'max_score_points' => '2.00',
        'category_scores' => [],
    ];
    $hidden = QuizAttempt::query()->create($base + ['result_snapshot' => $snapshot + ['settings' => ['final_correction' => false]]]);
    $visible = QuizAttempt::query()->create($base + ['result_snapshot' => $snapshot + ['settings' => ['final_correction' => true]]]);

    $this->getJson('/api/v1/quiz-attempts/'.$hidden->id.'/result')->assertUnauthorized();
    $this->actingAs($owner, 'sanctum')->getJson('/api/v1/quiz-attempts/'.$hidden->id.'/result')
        ->assertOk()->assertJsonPath('data.score', 1)->assertJsonPath('data.final_correction', false)
        ->assertJsonMissingPath('data.questions')->assertJsonMissingPath('data.result_snapshot');
    $this->getJson('/api/v1/quiz-attempts/'.$visible->id.'/result')
        ->assertOk()->assertJsonPath('data.final_correction', true)
        ->assertJsonPath('data.questions.0.correct_answers', ['A'])
        ->assertJsonPath('data.questions.0.explanation', 'Pembahasan privat')
        ->assertJsonMissingPath('data.result_snapshot');
    $this->actingAs($other, 'sanctum')->getJson('/api/v1/quiz-attempts/'.$visible->id.'/result')->assertNotFound();
    $inProgress = QuizAttempt::query()->create(array_replace($base, ['status' => 'in_progress', 'result_snapshot' => $snapshot]));
    $this->actingAs($owner, 'sanctum')->getJson('/api/v1/quiz-attempts/'.$inProgress->id.'/result')->assertNotFound();
});

it('advances separate category timers in order and records category time', function () {
    $owner = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => 'Timer per kategori',
        'duration_minutes' => 10,
        'settings' => ['categorized' => true, 'same_category_duration' => false, 'randomize_questions' => false, 'randomize_choices' => false],
        'questions' => [],
        'question_bank' => [
            ['name' => 'Kategori Satu', 'show_count' => 1, 'duration_minutes' => 1, 'questions' => [[
                'number' => 1, 'prompt' => 'Soal satu?', 'choices' => ['A' => 'A'], 'answers' => ['A'],
            ]]],
            ['name' => 'Kategori Dua', 'show_count' => 1, 'duration_minutes' => 2, 'questions' => [[
                'number' => 1, 'prompt' => 'Soal dua?', 'choices' => ['B' => 'B'], 'answers' => ['B'],
            ]]],
        ],
    ]);
    $attemptId = $this->actingAs($owner, 'sanctum')->postJson('/api/v1/quizzes/'.$quiz->id.'/attempts')
        ->assertCreated()->json('data.attempt_id');
    $this->getJson('/api/v1/quiz-attempts/'.$attemptId.'/questions/0')
        ->assertOk()->assertJsonPath('data.timer.mode', 'separate_categories')
        ->assertJsonPath('data.timer.remaining_seconds', 60);
    $this->getJson('/api/v1/quiz-attempts/'.$attemptId.'/questions/1')->assertForbidden();
    $this->putJson('/api/v1/quiz-attempts/'.$attemptId.'/answers/1', ['answer_ids' => ['B']])->assertForbidden();
    $this->postJson('/api/v1/quiz-attempts/'.$attemptId.'/advance-category')->assertUnprocessable();
    $this->putJson('/api/v1/quiz-attempts/'.$attemptId.'/answers/0', ['answer_ids' => ['A']])->assertOk();
    $this->postJson('/api/v1/quiz-attempts/'.$attemptId.'/advance-category')
        ->assertOk()->assertJsonPath('data.active_category_index', 1)
        ->assertJsonPath('data.question.prompt', 'Soal dua?')
        ->assertJsonPath('data.timer.remaining_seconds', 120);
    $this->putJson('/api/v1/quiz-attempts/'.$attemptId.'/answers/1', ['answer_ids' => ['B']])->assertOk();
    $this->postJson('/api/v1/quiz-attempts/'.$attemptId.'/complete')
        ->assertOk()->assertJsonPath('data.score', 2)->assertJsonPath('data.duration_seconds', 0);

    $secondAttempt = $this->postJson('/api/v1/quizzes/'.$quiz->id.'/attempts')->assertCreated()->json('data.attempt_id');
    $this->travel(61)->seconds();
    $this->putJson('/api/v1/quiz-attempts/'.$secondAttempt.'/answers/0', ['answer_ids' => ['A']])->assertStatus(410);
    $this->postJson('/api/v1/quiz-attempts/'.$secondAttempt.'/advance-category')
        ->assertOk()->assertJsonPath('data.timed_out', true)->assertJsonPath('data.active_category_index', 1);
});

it('only reveals correction when enabled and locks a checked answer', function () {
    $user = User::factory()->create();
    $quiz = Quiz::query()->create(['user_id' => $user->id, 'title' => 'Quiz', 'duration_minutes' => 10, 'questions' => [['prompt' => 'Test', 'choices' => ['A' => 'Yes'], 'answer' => 'A']]]);
    $id = $this->actingAs($user, 'sanctum')->postJson('/api/v1/quizzes/'.$quiz->id.'/attempts')->json('data.attempt_id');
    $url = '/api/v1/quiz-attempts/'.$id;
    $question = $this->getJson($url.'/questions/0')->assertJsonPath('data.correction', null);
    $choice = $question->json('data.question.choices.0.id');
    $answer = ['answer_ids' => [$choice]];
    $this->putJson($url.'/answers/0', $answer + ['check' => true])->assertForbidden();
    $this->putJson($url.'/answers/0', $answer + ['doubtful' => true])->assertOk();
    $this->postJson($url.'/complete')->assertUnprocessable();
    $attempt = QuizAttempt::query()->findOrFail($id);
    $snapshot = $attempt->result_snapshot;
    $snapshot['settings']['immediate_correction'] = true;
    $attempt->update(['result_snapshot' => $snapshot]);
    $this->putJson($url.'/answers/0', $answer + ['check' => true])->assertOk()->assertDontSee('correct_answers');
    $this->getJson($url.'/questions/0')->assertJsonPath('data.correction.correct_answers.0', $choice);
    $this->putJson($url.'/answers/0', $answer)->assertConflict();
    $this->postJson($url.'/complete')->assertOk();
});
