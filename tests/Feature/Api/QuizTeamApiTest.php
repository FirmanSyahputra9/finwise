<?php

use App\Models\ChatConnection;
use App\Models\Quiz;
use App\Models\QuizTeam;
use App\Models\User;

it('locks team membership and answers during a session', function () {
    [$host,$member,$other] = User::factory()->count(3)->create();
    $quiz = Quiz::query()->create(['user_id' => $host->id, 'title' => 'Quiz', 'duration_minutes' => 10, 'questions' => [['prompt' => 'Test', 'choices' => ['A' => 'One', 'B' => 'Two'], 'answer' => 'A', 'explanation' => 'secret']]]);
    $url = '/api/v1/quiz-teams';
    $payload = ['quiz_id' => $quiz->id, 'name' => 'Team', 'invitee_ids' => [$member->id]];
    $this->postJson($url, $payload)->assertUnauthorized();
    $this->actingAs($host, 'sanctum')->postJson($url, $payload)->assertUnprocessable();
    ChatConnection::query()->create(['user_one_id' => $host->id, 'user_two_id' => $member->id, 'requested_by' => $host->id, 'status' => 'accepted']);
    $team = $url.'/'.$this->postJson($url, $payload)->assertCreated()->json('data.id');
    $this->postJson($team.'/sessions')->assertUnprocessable();
    $this->actingAs($other, 'sanctum')->postJson($team.'/accept')->assertNotFound();
    $this->actingAs($member, 'sanctum')->getJson($url)->assertJsonPath('data.0.invited', true);
    $this->postJson($team.'/accept')->assertOk();
    $this->postJson($team.'/leave')->assertConflict();
    $this->postJson($team.'/sessions')->assertNotFound();
    $id = $this->actingAs($host, 'sanctum')->postJson($team.'/sessions')->assertOk()->json('data.session_id');
    $this->postJson($team.'/remove', ['user_id' => $member->id])->assertConflict();
    $game = '/api/v1/quiz-team-sessions/'.$id;
    $this->actingAs($other, 'sanctum')->getJson($game)->assertForbidden();
    $this->actingAs($member, 'sanctum')->getJson($game)->assertOk()->assertDontSee('secret')->assertDontSee('correct_answers');
    $answer = ['index' => 0, 'answers' => ['A']];
    $this->postJson($game.'/selections', $answer)->assertOk();
    $this->postJson($game.'/finalize', $answer)->assertForbidden();
    $this->actingAs($host, 'sanctum')->postJson($game.'/finalize', $answer)->assertOk()->assertJsonPath('data.score', 1);
    $this->postJson($game.'/finalize', $answer)->assertConflict();
    $this->postJson($game.'/advance', ['index' => 0])->assertJsonPath('data.status', 'completed');
    $this->getJson('/api/v1/quizzes/'.$quiz->id.'/team-ranking')->assertJsonPath('data.0.score', 1);
});

it('restricts disbanding an active team session to its leader', function () {
    [$host,$player] = User::factory()->count(2)->create();
    $quiz = Quiz::query()->create(['user_id' => $host->id, 'title' => 'Quiz', 'duration_minutes' => 10, 'questions' => [['prompt' => 'Test', 'choices' => ['A' => 'Yes'], 'answer' => 'A']]]);
    $team = QuizTeam::query()->create(['quiz_id' => $quiz->id, 'leader_id' => $host->id, 'name' => 'Team', 'invitee_ids' => [], 'member_ids' => [$host->id, $player->id], 'members' => [$host->only('id', 'name'), $player->only('id', 'name')]]);
    $session = $this->actingAs($host, 'sanctum')->postJson('/api/v1/quiz-teams/'.$team->id.'/sessions')->assertOk()->json('data.session_id');
    $url = '/api/v1/quiz-team-sessions/'.$session;
    $this->actingAs($player, 'sanctum')->deleteJson($url)->assertNotFound();
    $this->actingAs($host, 'sanctum')->deleteJson($url)->assertOk();
    $this->assertDatabaseMissing('quiz_teams', ['id' => $team->id]);
    $this->assertDatabaseMissing('quiz_team_sessions', ['id' => $session]);
});

it('handles invitation cancellation, decline, removal and leave cooldown', function () {
    [$host,$member] = User::factory()->count(2)->create();
    $quiz = Quiz::query()->create(['user_id' => $host->id, 'title' => 'Quiz', 'duration_minutes' => 10, 'questions' => []]);
    ChatConnection::query()->create(['user_one_id' => $host->id, 'user_two_id' => $member->id, 'requested_by' => $host->id, 'status' => 'accepted']);
    $base = '/api/v1/quiz-teams';
    $team = $base.'/'.$this->actingAs($host, 'sanctum')->postJson($base, ['quiz_id' => $quiz->id, 'name' => 'Room'])->assertCreated()->json('data.id');
    $target = ['user_id' => $member->id];
    foreach (['cancel', 'decline', 'remove', 'leave'] as $action) {
        $this->actingAs($host, 'sanctum')->postJson($team.'/invite', $target)->assertOk();
        if (in_array($action, ['remove', 'leave'], true)) {
            $this->actingAs($member, 'sanctum')->postJson($team.'/accept')->assertOk();
        }
        if ($action === 'leave') {
            $this->travel(61)->seconds();
        }
        $this->actingAs(in_array($action, ['cancel', 'remove'], true) ? $host : $member, 'sanctum')->postJson($team.'/'.$action, $target)->assertOk();
        $this->actingAs($member, 'sanctum')->getJson($base)->assertJsonCount(0, 'data');
    }
    $this->actingAs($host, 'sanctum')->postJson($team.'/disband')->assertOk();
});
