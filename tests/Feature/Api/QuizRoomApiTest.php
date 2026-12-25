<?php

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizRoom;
use App\Models\User;
use Illuminate\Support\Str;

it('requires authentication and valid room filters', function () {
    $this->getJson('/api/v1/quiz-rooms')->assertUnauthorized();
    $this->actingAs(User::factory()->create(), 'sanctum')
        ->getJson('/api/v1/quiz-rooms?scope=other&view=private&page=0')
        ->assertUnprocessable()->assertJsonValidationErrors(['scope', 'view', 'page'], 'error.errors');
});

it('isolates created and joined rooms and applies dashboard schedules', function () {
    $this->freezeTime();
    $user = User::factory()->create();
    $other = User::factory()->create();
    $quiz = Quiz::query()->create(['user_id' => $other->id, 'title' => 'Quiz', 'duration_minutes' => 10, 'questions' => [['answer' => 'secret']]]);
    $make = fn (User $owner, int $start, int $end) => QuizRoom::query()->create([
        'creator_id' => $owner->id, 'quiz_id' => $quiz->id, 'uuid' => (string) Str::uuid(),
        'name' => 'Room', 'starts_at' => now()->addMinutes($start), 'ends_at' => now()->addMinutes($end),
    ]);
    $make($other, -1, 5);
    $mine = $make($user, 1, 5);
    $make($user, -5, 0);
    $active = $make($other, 0, 5);
    $done = $make($other, -1, 5);
    foreach ([$mine, $active, $done, $make($other, 1, 5), $make($other, -5, 0)] as $room) {
        $room->members()->attach($user->id);
    }
    QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'quiz_room_id' => $done->id, 'user_id' => $user->id, 'status' => 'completed', 'score' => 1, 'total_questions' => 1]);
    $this->actingAs($user, 'sanctum')->getJson('/api/v1/quiz-rooms')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.uuid', $mine->uuid)->assertJsonPath('data.0.status', 'upcoming');
    $this->getJson('/api/v1/quiz-rooms?scope=joined')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.uuid', $active->uuid)->assertJsonPath('data.0.status', 'active')->assertDontSee('secret');
    $this->getJson('/api/v1/quiz-rooms?scope=joined&view=all')->assertJsonCount(4, 'data')->assertJsonMissing(['uuid' => $mine->uuid]);
    foreach (range(1, 9) as $i) {
        $make($user, -1, 5);
    }
    $this->getJson('/api/v1/quiz-rooms?view=all&page=99')->assertJsonPath('meta.page', 2)
        ->assertJsonPath('meta.total', 11)->assertJsonCount(1, 'data')->assertJsonPath('data.0.uuid', $mine->uuid);
});

it('creates a room for the authenticated host using a catalog quiz and UTC schedule', function () {
    $host = User::factory()->create();
    $quiz = Quiz::query()->create(['user_id' => User::factory()->create()->id, 'title' => 'Catalog', 'duration_minutes' => 10, 'questions' => [['answer' => 'secret']]]);
    $payload = [
        'quiz_id' => $quiz->id, 'name' => 'Belajar', 'welcome_message' => 'Halo',
        'starts_at' => '2030-01-01T09:00:00+07:00', 'ends_at' => '2030-01-01T03:00:00.000Z',
        'leaderboard_visibility' => 'completed_only', 'result_visibility' => 'none',
        'creator_id' => $quiz->user_id, 'uuid' => (string) Str::uuid(),
    ];
    $this->postJson('/api/v1/quiz-rooms', $payload)->assertUnauthorized();
    $response = $this->actingAs($host, 'sanctum')->postJson('/api/v1/quiz-rooms', $payload)
        ->assertCreated()->assertJsonPath('data.starts_at', '2030-01-01T02:00:00.000000Z')
        ->assertJsonPath('data.ends_at', '2030-01-01T03:00:00.000000Z')
        ->assertJsonPath('data.quiz_title', 'Catalog')->assertDontSee('secret');
    $room = QuizRoom::query()->sole();
    expect($room->creator_id)->toBe($host->id)
        ->and($room->uuid)->not->toBe($payload['uuid'])->toBe($response->json('data.uuid'))
        ->and(Str::isUuid($room->uuid))->toBeTrue()
        ->and($room->result_visibility)->toBe('none')
        ->and($room->welcome_message)->toBe('Halo');
    $this->getJson('/api/v1/quiz-rooms?view=all')->assertJsonPath('data.0.uuid', $room->uuid);
});

it('rejects invalid room settings, missing quizzes and invalid schedules without writing', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');
    $payload = [
        'quiz_id' => 99999, 'name' => 'Room',
        'starts_at' => '2030-01-01T02:00:00Z', 'ends_at' => '2030-01-01T03:00:00Z',
        'leaderboard_visibility' => 'all_joined', 'result_visibility' => 'all_members',
    ];
    $this->postJson('/api/v1/quiz-rooms', $payload)->assertNotFound();
    $invalid = ['name' => str_repeat('a', 121), 'welcome_message' => str_repeat('a', 2001),
        'result_visibility' => 'public', 'leaderboard_visibility' => 'invalid', 'quiz_id' => 0,
        'starts_at' => 'tomorrow', 'ends_at' => '2030-01-01'];
    $this->postJson('/api/v1/quiz-rooms', $invalid)->assertUnprocessable()
        ->assertJsonValidationErrors(array_keys($invalid), 'error.errors');
    foreach (['2030-01-01T09:00:00+07:00', '2030-01-01T01:00:00Z', '2030-01-01T02:00:00.100Z'] as $end) {
        $this->postJson('/api/v1/quiz-rooms', ['ends_at' => $end] + $payload)->assertUnprocessable()
            ->assertJsonValidationErrors('ends_at', 'error.errors');
    }
    $this->assertDatabaseCount('quiz_rooms', 0);
});

it('joins from a UUID or invite URL once without starting an attempt', function (int $start, int $end, string $status) {
    $this->freezeSecond();
    $host = User::factory()->create();
    $user = User::factory()->create();
    $quiz = Quiz::query()->create(['user_id' => $host->id, 'title' => 'Quiz', 'duration_minutes' => 10, 'questions' => [['answer' => 'secret']]]);
    $room = QuizRoom::query()->create([
        'creator_id' => $host->id, 'quiz_id' => $quiz->id, 'uuid' => (string) Str::uuid(),
        'name' => 'Room', 'starts_at' => now()->addMinutes($start), 'ends_at' => now()->addMinutes($end),
    ]);
    $path = '/api/v1/quiz-rooms/join';
    $joinedAt = now()->toISOString();
    $this->actingAs($user, 'sanctum')->postJson($path, ['invite' => $room->uuid, 'user_id' => $host->id])
        ->assertOk()->assertJsonPath('data.status', $status)->assertJsonPath('data.joined_at', $joinedAt)
        ->assertJsonPath('data.uuid', $room->uuid)->assertDontSee('secret');
    $this->travel(5)->seconds();
    $this->postJson($path, ['invite' => route('quiz.room.show', $room->uuid).'?src=chat'])
        ->assertOk()->assertJsonPath('data.joined_at', $joinedAt);
    expect($room->memberships()->sole()->user_id)->toBe($user->id);
    $this->assertDatabaseCount('quiz_attempts', 0);
    $this->getJson('/api/v1/quiz-rooms?scope=joined&view=all')->assertJsonPath('data.0.uuid', $room->uuid);
})->with([[5, 10, 'upcoming'], [-5, 5, 'active'], [-10, -5, 'ended']]);

it('rejects unauthenticated, invalid and unknown room invitations', function () {
    $path = '/api/v1/quiz-rooms/join';
    $this->postJson($path)->assertUnauthorized();
    $this->actingAs(User::factory()->create(), 'sanctum');
    foreach ([null, [], 'bad', 'https://example.org/quiz/room/invalid', str_repeat('x', 256)] as $invite) {
        $this->postJson($path, ['invite' => $invite])->assertUnprocessable()->assertJsonValidationErrors('invite', 'error.errors');
    }
    $this->postJson($path, ['invite' => (string) Str::uuid()])->assertNotFound();
    $this->assertDatabaseCount('quiz_room_members', 0);
});

it('enforces room access through completion, visibility and owner reset', function () {
    [$host,$player,$other] = User::factory()->count(3)->create();
    $quiz = Quiz::query()->create(['user_id' => $host->id, 'title' => 'Quiz', 'duration_minutes' => 10, 'questions' => [['prompt' => 'Test', 'choices' => ['A' => 'One', 'B' => 'Two'], 'answer' => 'A']]]);
    $room = QuizRoom::query()->create(['creator_id' => $host->id, 'quiz_id' => $quiz->id, 'uuid' => (string) Str::uuid(), 'name' => 'Room', 'starts_at' => now()->subMinute(), 'ends_at' => now()->addHour(), 'result_visibility' => 'none', 'leaderboard_visibility' => 'completed_only']);
    $room->members()->attach($player->id);
    $url = '/api/v1/quiz-rooms/'.$room->uuid;
    $this->actingAs($other, 'sanctum')->getJson($url)->assertNotFound();
    $this->postJson($url.'/attempts')->assertNotFound();
    $this->actingAs($player, 'sanctum')->getJson($url)->assertOk()->assertJsonPath('data.is_member', true);
    $this->getJson($url.'/members')->assertOk()->assertJsonPath('data.0.user_id', $player->id);
    $this->getJson($url.'/leaderboard')->assertForbidden();
    $id = $this->postJson($url.'/attempts')->assertCreated()->json('data.attempt_id');
    $this->postJson($url.'/attempts')->assertOk()->assertJsonPath('data.attempt_id', $id);
    $play = $url.'/attempts/'.$id;
    $this->getJson('/api/v1/quiz-attempts/'.$id.'/questions/0')->assertNotFound();
    $q = $this->getJson($play.'/questions/0')->assertOk()->assertDontSee('correct_answers');
    $this->putJson($play.'/answers/0', ['answer_ids' => [$q->json('data.question.choices.0.id')]])->assertOk();
    $this->postJson($play.'/complete')->assertOk();
    $this->getJson($url.'/leaderboard')->assertOk()->assertJsonCount(1, 'data');
    $this->postJson($url.'/attempts')->assertConflict();
    $room->members()->attach($other->id);
    $this->actingAs($other, 'sanctum')->getJson($url.'/results/'.$id)->assertNotFound();
    $reset = $url.'/members/'.$player->id.'/attempts';
    $this->deleteJson($reset)->assertNotFound();
    $this->actingAs($host, 'sanctum')->getJson($url.'/results/'.$id)->assertOk();
    $this->deleteJson($reset)->assertOk();
    $this->actingAs($player, 'sanctum')->postJson($play.'/complete')->assertNotFound();
    $room->update(['ends_at' => now()]);
    $this->postJson($url.'/attempts')->assertGone();
});

it('only lets the host change or delete a room', function () {
    [$user,$other] = User::factory()->count(2)->create();
    $quiz = Quiz::query()->create(['user_id' => $user->id, 'title' => 'Quiz', 'duration_minutes' => 10, 'questions' => []]);
    $data = ['quiz_id' => $quiz->id, 'name' => 'Room', 'starts_at' => '2030-01-01T02:00:00Z', 'ends_at' => '2030-01-01T03:00:00Z', 'leaderboard_visibility' => 'all_joined', 'result_visibility' => 'all_members'];
    $url = '/api/v1/quiz-rooms';
    $path = $url.'/'.$this->actingAs($user, 'sanctum')->postJson($url, $data)->assertCreated()->json('data.uuid');
    $this->actingAs($other, 'sanctum')->putJson($path, $data)->assertNotFound();
    $this->deleteJson($path)->assertNotFound();
    $this->actingAs($user, 'sanctum')->putJson($path, ['name' => 'New'] + $data)->assertJsonPath('data.name', 'New');
    $this->deleteJson($path)->assertOk();
    $this->getJson($path)->assertNotFound();
});
