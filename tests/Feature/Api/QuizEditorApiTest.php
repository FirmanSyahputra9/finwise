<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('validates quiz questions and keeps editing privileges with the owner', function () {
    [$owner,$other] = User::factory()->count(2)->create();
    $url = '/api/v1/quizzes';
    $payload = ['user_id' => $other->id, 'title' => 'Test', 'duration_minutes' => 5, 'questions' => [['prompt' => 'First', 'choices' => ['A' => 'Yes', 'B' => 'No'], 'answers' => ['A']]]];
    $id = $this->actingAs($owner, 'sanctum')->postJson($url, $payload)->assertCreated()->json('data.id');
    $item = $url.'/'.$id;
    $this->getJson($item.'/editor')->assertJsonPath('data.questions.0.answers.0', 'A');
    $this->putJson($item, ['title' => 'Changed'] + $payload)->assertOk();
    $payload['questions'][0]['answers'] = ['X'];
    $this->putJson($item, $payload)->assertUnprocessable();
    $this->actingAs($other, 'sanctum')->getJson($item.'/editor')->assertNotFound();
    $this->putJson($item, $payload)->assertNotFound();
    $this->postJson($item.'/images')->assertNotFound();
    $this->deleteJson($item)->assertNotFound();
    $this->actingAs($owner, 'sanctum')->deleteJson($item)->assertOk();
    $this->assertDatabaseMissing('quizzes', ['id' => $id]);
});

it('previews and imports category text through the web parser', function () {
    $body = ['text' => "Nama kuis: Kuis ragu\nNavigasi nomor soal: Ya\nKategori: Umum\n1.\nPertanyaan: Pertama?\nPilihan 1. A\nJawaban: 1"];
    $url = '/api/v1/quizzes';
    $this->actingAs(User::factory()->create(), 'sanctum')->postJson($url.'/import', $body)->assertOk();
    $this->assertDatabaseCount('quizzes', 0);
    $id = $this->postJson($url, $body)->assertCreated()->json('data.id');
    $this->getJson($url.'/'.$id.'/editor')->assertOk()->assertJsonPath('data.question_bank.0.name', 'Umum');
    $this->postJson($url.'/'.$id.'/attempts')->assertCreated()->assertDontSee('correct_answers');
    $this->postJson($url.'/import', ['text' => 'Kategori:'])->assertUnprocessable();
});

it('binds private WebP images to their quiz and hides explanation images before correction', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $base = '/api/v1/quizzes';
    $payload = ['title' => 'Quiz', 'duration_minutes' => 5, 'questions' => [['prompt' => 'Text', 'choices' => ['A' => 'A'], 'answers' => ['A']]]];
    $path = $base.'/'.$this->actingAs($user, 'sanctum')->postJson($base, $payload)->json('data.id');
    $other = $base.'/'.$this->postJson($base, $payload)->json('data.id');
    $webp = base64_decode('UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEAAUAmJaQAA3AA/v89WAAAAA==', true);
    $upload = fn () => $this->post($path.'/images', ['image' => UploadedFile::fake()->createWithContent('test.webp', $webp)], ['Accept' => 'application/json'])->assertCreated()->json('data.uuid');
    $public = $upload();
    $hidden = $upload();
    $payload['questions'][0] = ['prompt' => '@gambar', 'choices' => ['A' => '@gambar'], 'answers' => ['A'], 'explanation' => '@gambar'];
    $payload['images'] = [['prompt' => [$public], 'choices' => ['A' => [$public]], 'explanation' => [$hidden]]];
    $this->putJson($other, $payload)->assertUnprocessable();
    $this->putJson($path, $payload)->assertOk();
    $this->postJson($path.'/attempts')->assertCreated()->assertJsonPath('data.question.images.0.id', $public)
        ->assertJsonPath('data.question.choices.0.images.0.id', $public)->assertDontSee($hidden);
});
