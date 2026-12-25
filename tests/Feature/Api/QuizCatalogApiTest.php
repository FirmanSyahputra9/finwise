<?php

use App\Models\Quiz;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('lists authenticated quiz summaries without revealing question content or answer keys', function () {
    $creator = User::factory()->create(['name' => 'Pembuat']);
    $viewer = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $creator->id,
        'title' => 'Kuis Aman',
        'description' => 'Ringkasan untuk aplikasi',
        'duration_minutes' => 25,
        'questions' => [['question' => 'PERTANYAAN RAHASIA', 'choices' => ['A', 'B'], 'answer' => 'KUNCI RAHASIA']],
        'settings' => ['categorized' => false, 'randomize_questions' => true, 'final_correction' => true],
    ]);

    $this->getJson('/api/v1/quizzes')->assertUnauthorized();
    $response = $this->actingAs($viewer, 'sanctum')->getJson('/api/v1/quizzes');
    $response->assertOk()->assertJsonPath('data.0.id', $quiz->id)
        ->assertJsonPath('data.0.selected_question_count', 1)
        ->assertJsonPath('data.0.creator.name', 'Pembuat')
        ->assertJsonPath('meta.per_page', 10);
    expect($response->json('data.0'))->not->toHaveKey('questions');

    $detail = $this->getJson('/api/v1/quizzes/'.$quiz->id)->assertOk()
        ->assertJsonPath('data.preview_settings.randomize_questions', true)
        ->assertJsonPath('data.preview_settings.final_correction', true);
    expect(json_encode($detail->json(), JSON_THROW_ON_ERROR))
        ->not->toContain('PERTANYAAN RAHASIA')
        ->not->toContain('KUNCI RAHASIA');
});

it('searches quiz title, description, and creator and applies creator filters', function () {
    $owner = User::factory()->create(['name' => 'Nama Pembuat Unik']);
    $other = User::factory()->create(['name' => 'Pengguna Lain']);
    $mine = Quiz::query()->create(['user_id' => $owner->id, 'title' => 'Kuis Saya', 'questions' => []]);
    $byDescription = Quiz::query()->create([
        'user_id' => $other->id,
        'title' => 'Materi Umum',
        'description' => 'Kata pencarian unik',
        'questions' => [],
    ]);
    $byCreator = Quiz::query()->create(['user_id' => $owner->id, 'title' => 'Materi Lain', 'questions' => []]);

    $this->actingAs($owner, 'sanctum')->getJson('/api/v1/quizzes?q=unik')
        ->assertOk()->assertJsonCount(3, 'data')
        ->assertJsonFragment(['id' => $byDescription->id])
        ->assertJsonFragment(['id' => $byCreator->id]);
    $this->getJson('/api/v1/quizzes?creator=mine')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/quizzes?creator=others')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $byDescription->id);
    $this->getJson('/api/v1/quizzes?creator=invalid')->assertUnprocessable();
});

it('paginates the quiz catalog in pages of ten and hides nonexistent quiz ids', function () {
    $owner = User::factory()->create();
    foreach (range(1, 11) as $index) {
        Quiz::query()->create(['user_id' => $owner->id, 'title' => 'Kuis '.$index, 'questions' => []]);
    }

    $this->actingAs($owner, 'sanctum')->getJson('/api/v1/quizzes')
        ->assertOk()->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.total', 11)
        ->assertJsonPath('meta.last_page', 2);
    $this->getJson('/api/v1/quizzes?page=2')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/quizzes?page=0')->assertUnprocessable();
    $this->getJson('/api/v1/quizzes/999999')->assertNotFound();
});

it('lists popular quizzes by unique participants three per page and clamps page numbers', function () {
    $creator = User::factory()->create();
    $viewers = User::factory()->count(4)->create();
    $quizzes = collect(range(1, 4))->map(fn (int $index) => Quiz::query()->create([
        'user_id' => $creator->id,
        'title' => 'Populer '.$index,
        'questions' => [['question' => 'Rahasia', 'answer' => 'Jangan tampil']],
    ]));
    foreach ($quizzes as $quizIndex => $quiz) {
        $participants = $viewers->take(4 - $quizIndex);
        foreach ($participants as $viewer) {
            DB::table('quiz_participants')->insert([
                'quiz_id' => $quiz->id,
                'user_id' => $viewer->id,
                'created_at' => now(),
            ]);
        }
    }

    $this->actingAs($creator, 'sanctum')->getJson('/api/v1/quizzes/popular')
        ->assertOk()->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.id', $quizzes[0]->id)
        ->assertJsonPath('data.0.player_count', 4)
        ->assertJsonPath('data.1.player_count', 3)
        ->assertJsonPath('meta.per_page', 3)
        ->assertJsonPath('meta.last_page', 2);
    $this->getJson('/api/v1/quizzes/popular?page=2')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/quizzes/popular?page=999')->assertOk()
        ->assertJsonPath('meta.page', 2)->assertJsonCount(1, 'data');
});
