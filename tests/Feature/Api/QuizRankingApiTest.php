<?php

use App\Models\ChatConnection;
use App\Models\ChatContactNickname;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizRoom;
use App\Models\User;
use Illuminate\Support\Str;

it('returns completed solo quiz rankings with private display names and excludes rooms', function () {
    $viewer = User::factory()->create(['name' => 'Nama Akun']);
    $other = User::factory()->create(['name' => 'Pemain Lain']);
    $quizOwner = User::factory()->create();
    $quiz = Quiz::query()->create(['user_id' => $quizOwner->id, 'title' => 'Peringkat', 'questions' => []]);
    $connection = ChatConnection::query()->create([
        'user_one_id' => min($viewer->id, $other->id),
        'user_two_id' => max($viewer->id, $other->id),
        'requested_by' => $viewer->id,
        'status' => 'accepted',
    ]);
    ChatContactNickname::query()->create(['owner_id' => $viewer->id, 'contact_id' => $other->id, 'nickname' => 'Kawan']);
    QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'user_id' => $other->id, 'score' => 9, 'total_questions' => 10, 'status' => 'completed']);
    QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'user_id' => $viewer->id, 'score' => 7, 'total_questions' => 10, 'status' => 'completed']);
    QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'user_id' => $viewer->id, 'score' => 10, 'total_questions' => 10, 'status' => 'in_progress']);
    $room = QuizRoom::query()->create([
        'uuid' => (string) Str::uuid(),
        'quiz_id' => $quiz->id,
        'creator_id' => $quizOwner->id,
        'name' => 'Room',
        'starts_at' => now()->subMinute(),
        'ends_at' => now()->addHour(),
    ]);
    QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'user_id' => $viewer->id, 'score' => 10, 'total_questions' => 10, 'status' => 'completed', 'quiz_room_id' => $room->id]);

    $this->getJson('/api/v1/quizzes/'.$quiz->id.'/ranking')->assertUnauthorized();
    $this->actingAs($viewer, 'sanctum')->getJson('/api/v1/quizzes/'.$quiz->id.'/ranking')
        ->assertOk()->assertJsonPath('data.0.display_name', 'Kawan')
        ->assertJsonPath('data.0.name', 'Pemain Lain')
        ->assertJsonPath('data.0.best_score', 9)
        ->assertJsonPath('data.1.user_id', $viewer->id)
        ->assertJsonPath('data.1.rank', 2)
        ->assertJsonPath('data.1.attempts', 1)
        ->assertJsonPath('viewer_rank', 2)
        ->assertJsonPath('meta.total', 2);
    $this->getJson('/api/v1/quizzes/999999/ranking')->assertNotFound();
});

it('uses the web global ranking rules and requires three completed solo quizzes', function () {
    $viewer = User::factory()->create(['name' => 'Global Viewer']);
    $leader = User::factory()->create(['name' => 'Global Leader']);
    $ineligible = User::factory()->create(['name' => 'Dua Kuis']);
    $creator = User::factory()->create();
    foreach (range(1, 3) as $index) {
        $quiz = Quiz::query()->create(['user_id' => $creator->id, 'title' => 'Global '.$index, 'questions' => []]);
        QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'user_id' => $leader->id, 'score' => 10, 'total_questions' => 10, 'status' => 'completed']);
        QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'user_id' => $viewer->id, 'score' => 5, 'total_questions' => 10, 'status' => 'completed']);
        if ($index < 3) {
            QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'user_id' => $ineligible->id, 'score' => 9, 'total_questions' => 10, 'status' => 'completed']);
        }
    }

    $this->actingAs($viewer, 'sanctum')->getJson('/api/v1/quizzes/rankings/global')
        ->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.user_id', $leader->id)
        ->assertJsonPath('data.0.rank', 1)
        ->assertJsonPath('data.0.quiz_count', 3)
        ->assertJsonPath('data.1.user_id', $viewer->id)
        ->assertJsonPath('data.1.average_percentile', 0)
        ->assertJsonPath('viewer_rank', 2);
});

it('includes the current user rank when it falls below the top fifty', function () {
    $creator = User::factory()->create();
    $quiz = Quiz::query()->create(['user_id' => $creator->id, 'title' => 'Top 50', 'questions' => []]);
    $players = User::factory()->count(51)->create();
    foreach ($players as $index => $player) {
        QuizAttempt::query()->create([
            'quiz_id' => $quiz->id,
            'user_id' => $player->id,
            'score' => 51 - $index,
            'total_questions' => 100,
            'status' => 'completed',
        ]);
    }
    $viewer = $players->last();

    $this->actingAs($viewer, 'sanctum')->getJson('/api/v1/quizzes/'.$quiz->id.'/ranking')
        ->assertOk()->assertJsonCount(51, 'data')
        ->assertJsonPath('meta.total', 51)
        ->assertJsonPath('data.50.user_id', $viewer->id)
        ->assertJsonPath('data.50.rank', 51)
        ->assertJsonPath('viewer_rank', 51);
});
