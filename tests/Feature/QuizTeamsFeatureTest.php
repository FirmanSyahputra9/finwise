<?php

use App\Livewire\Quiz as QuizPage;
use App\Livewire\QuizTeamGame;
use App\Livewire\QuizTeams;
use App\Models\ChatConnection;
use App\Models\Quiz;
use App\Models\QuizTeam;
use App\Models\QuizTeamSession;
use App\Models\User;
use Livewire\Livewire;

function quizTeamFixture(): Quiz
{
    return Quiz::query()->create([
        'user_id' => User::factory()->create()->id,
        'title' => 'Team quiz',
        'duration_minutes' => 30,
        'questions' => [['prompt' => 'Question?', 'choices' => ['A' => 'Wrong', 'B' => 'Right'], 'answer' => 'B']],
    ]);
}

function quizTeamSession(Quiz $quiz, QuizTeam $team, User $leader, string $status = 'active'): QuizTeamSession
{
    return QuizTeamSession::query()->create([
        'team_id' => $team->id, 'quiz_id' => $quiz->id, 'started_by' => $leader->id,
        'status' => $status, 'question_index' => 0, 'score' => 0, 'duration_minutes' => 30,
        'started_at' => now(), 'finished_at' => $status === 'completed' ? now() : null,
        'roster_snapshot' => $team->members, 'questions_snapshot' => $quiz->questions,
        'roster_key' => hash('sha256', implode(',', $team->member_ids)), 'answer_selections' => [],
    ]);
}

it('deletes an unfinished team when its leader leaves and redirects remaining players cleanly', function () {
    $quiz = quizTeamFixture();
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $team = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Bintang',
        'member_ids' => [$leader->id, $member->id],
        'members' => [['id' => $leader->id, 'name' => $leader->name], ['id' => $member->id, 'name' => $member->name]],
        'invitee_ids' => [],
    ]);
    $session = quizTeamSession($quiz, $team, $leader);

    $memberGame = Livewire::actingAs($member)->test(QuizTeamGame::class, ['session' => $session->id]);
    Livewire::actingAs($leader)->test(QuizTeamGame::class, ['session' => $session->id])
        ->call('backToTeams')->assertRedirect(route('quiz.teams.for', $quiz->id));

    expect(QuizTeam::query()->find($team->id))->toBeNull()
        ->and(QuizTeamSession::query()->find($session->id))->toBeNull();

    $memberGame->call('pollRoom')->assertRedirect(route('quiz.teams.for', $quiz->id));
});

it('keeps completed team results when the leader leaves', function () {
    $quiz = quizTeamFixture();
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $team = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Bintang',
        'member_ids' => [$leader->id, $member->id],
        'members' => [['id' => $leader->id, 'name' => $leader->name], ['id' => $member->id, 'name' => $member->name]],
        'invitee_ids' => [],
    ]);
    $session = quizTeamSession($quiz, $team, $leader, 'completed');

    Livewire::actingAs($leader)->test(QuizTeamGame::class, ['session' => $session->id])
        ->call('backToTeams')->assertRedirect(route('quiz.teams.for', $quiz->id));

    expect(QuizTeam::query()->find($team->id))->not->toBeNull()
        ->and(QuizTeamSession::query()->find($session->id))->not->toBeNull();
});

it('shows incoming invitations and moves an accepted invitee into the team roster', function () {
    $quiz = quizTeamFixture();
    $leader = User::factory()->create();
    $invitee = User::factory()->create();
    ChatConnection::query()->create([
        'user_one_id' => min($leader->id, $invitee->id),
        'user_two_id' => max($leader->id, $invitee->id),
        'requested_by' => $leader->id,
        'status' => 'accepted',
    ]);
    $team = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Bintang',
        'member_ids' => [$leader->id], 'members' => [['id' => $leader->id, 'name' => $leader->name]],
        'invitee_ids' => [$invitee->id],
    ]);

    Livewire::actingAs($invitee)->test(QuizPage::class)
        ->assertSee(__('ui.quiz_team_invitation_notice', ['count' => 1]));

    Livewire::actingAs($invitee)->test(QuizTeams::class)
        ->assertSee('Bintang')
        ->call('acceptInvitation', $team->id)
        ->assertSee(__('ui.quiz_team_joined', ['name' => 'Bintang']))
        ->assertSee(__('ui.quiz_team_no_invitations'));

    expect($team->fresh()->invitee_ids)->toBe([])
        ->and($team->fresh()->member_ids)->toContain($invitee->id)
        ->and(collect($team->fresh()->members)->pluck('id'))->toContain($invitee->id);
});

it('limits a user to one active team and allows joining after the current team is completed', function () {
    $quiz = quizTeamFixture();
    $firstLeader = User::factory()->create();
    $secondLeader = User::factory()->create();
    $member = User::factory()->create();
    ChatConnection::query()->create([
        'user_one_id' => min($secondLeader->id, $member->id),
        'user_two_id' => max($secondLeader->id, $member->id),
        'requested_by' => $secondLeader->id,
        'status' => 'accepted',
    ]);
    $currentTeam = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $firstLeader->id, 'name' => 'Tim saat ini',
        'member_ids' => [$firstLeader->id, $member->id],
        'members' => [['id' => $firstLeader->id, 'name' => $firstLeader->name], ['id' => $member->id, 'name' => $member->name]],
        'invitee_ids' => [],
    ]);
    $invitedTeam = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $secondLeader->id, 'name' => 'Tim baru',
        'member_ids' => [$secondLeader->id], 'members' => [['id' => $secondLeader->id, 'name' => $secondLeader->name]],
        'invitee_ids' => [$member->id],
    ]);

    Livewire::actingAs($member)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->call('acceptInvitation', $invitedTeam->id)
        ->assertHasErrors('teamInvitation')
        ->assertSee(__('ui.quiz_team_one_active_team'));
    Livewire::actingAs($member)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->set('teamName', 'Tim tambahan')
        ->call('createTeam')
        ->assertHasErrors('team')
        ->assertSee(__('ui.quiz_team_one_active_team'));
    expect($invitedTeam->fresh()->member_ids)->not->toContain($member->id);

    quizTeamSession($quiz, $currentTeam, $firstLeader, 'completed');
    Livewire::actingAs($member)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->call('acceptInvitation', $invitedTeam->id)
        ->assertHasNoErrors()
        ->assertSee(__('ui.quiz_team_joined', ['name' => 'Tim baru']));

    expect($invitedTeam->fresh()->member_ids)->toContain($member->id);
});

it('lets the leader delete an unplayed team but preserves a team after a game starts', function () {
    $quiz = quizTeamFixture();
    $leader = User::factory()->create();
    $emptyTeam = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Kosong',
        'member_ids' => [$leader->id], 'members' => [['id' => $leader->id, 'name' => $leader->name]],
        'invitee_ids' => [],
    ]);

    Livewire::actingAs($leader)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->call('requestDeleteTeam', $emptyTeam->id)
        ->assertSet('pendingDeleteTeamId', $emptyTeam->id)
        ->assertSee(__('ui.quiz_team_delete_confirm'))
        ->call('cancelDeleteTeam')
        ->assertSet('pendingDeleteTeamId', null)
        ->call('requestDeleteTeam', $emptyTeam->id)
        ->call('deleteTeam')
        ->assertHasNoErrors()
        ->assertSee(__('ui.quiz_team_deleted'));
    expect(QuizTeam::query()->find($emptyTeam->id))->toBeNull();

    $playedTeam = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Sudah mulai',
        'member_ids' => [$leader->id], 'members' => [['id' => $leader->id, 'name' => $leader->name]],
        'invitee_ids' => [],
    ]);
    quizTeamSession($quiz, $playedTeam, $leader);

    Livewire::actingAs($leader)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->call('requestDeleteTeam', $playedTeam->id)
        ->assertHasErrors('team')
        ->assertSee(__('ui.quiz_team_cannot_delete_played'));
    expect(QuizTeam::query()->find($playedTeam->id))->not->toBeNull();
});

it('opens and closes the create-team form from its icon button', function () {
    $quiz = quizTeamFixture();
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->assertSet('showCreateTeamForm', false)
        ->assertDontSee(__('ui.quiz_team_name'))
        ->call('toggleCreateTeamForm')
        ->assertSet('showCreateTeamForm', true)
        ->assertSee(__('ui.quiz_team_name'))
        ->call('toggleCreateTeamForm')
        ->assertSet('showCreateTeamForm', false)
        ->assertDontSee(__('ui.quiz_team_name'));
});

it('lets only members submit provisional answers while the leader chooses the final answer', function () {
    $quiz = quizTeamFixture();
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $team = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Bintang',
        'member_ids' => [$leader->id, $member->id],
        'members' => [['id' => $leader->id, 'name' => $leader->name], ['id' => $member->id, 'name' => $member->name]],
        'invitee_ids' => [],
    ]);
    $room = quizTeamSession($quiz, $team, $leader);

    Livewire::actingAs($leader)->test(QuizTeamGame::class, ['session' => $room->id])
        ->assertDontSee(__('ui.quiz_team_submit_choice'))
        ->assertDontSee(__('ui.quiz_team_your_choice'))
        ->assertSee(__('ui.quiz_team_final_answer'))
        ->assertSee(__('ui.quiz_team_choices'))
        ->assertSee($leader->name)
        ->assertSee(__('ui.quiz_team_waiting_choice'))
        ->call('saveSelection')
        ->assertForbidden();

    Livewire::actingAs($member)->test(QuizTeamGame::class, ['session' => $room->id])
        ->assertSee(__('ui.quiz_team_submit_choice'))
        ->assertSeeHtml('type="radio"')
        ->set('selectedSingleAnswer', 'A')
        ->set('selectedAnswers', ['A', 'B'])
        ->call('saveSelection')
        ->assertHasNoErrors();

    Livewire::actingAs($leader)->test(QuizTeamGame::class, ['session' => $room->id])
        ->assertSeeHtml('type="radio"')
        ->set('finalSingleAnswer', 'B')
        ->set('finalAnswers', ['A', 'B'])
        ->call('finalizeAnswer')
        ->assertHasNoErrors();

    expect($room->fresh()->answer_selections)->toBe([$member->id => ['A']])
        ->and($room->fresh()->final_answers)->toBe(['B']);
});

it('shows multi-select controls and a hint when a question has multiple correct answers', function () {
    $quiz = quizTeamFixture();
    $quiz->questions = [[
        'prompt' => 'Pilih dua jawaban.',
        'choices' => ['A' => 'Benar satu', 'B' => 'Benar dua', 'C' => 'Salah'],
        'answers' => ['A', 'B'],
    ]];
    $quiz->save();
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $team = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Bintang',
        'member_ids' => [$leader->id, $member->id],
        'members' => [['id' => $leader->id, 'name' => $leader->name], ['id' => $member->id, 'name' => $member->name]],
        'invitee_ids' => [],
    ]);
    $room = quizTeamSession($quiz, $team, $leader);

    Livewire::actingAs($member)->test(QuizTeamGame::class, ['session' => $room->id])
        ->assertSee(__('ui.quiz_multiple_answer_hint'))
        ->assertSeeHtml('type="checkbox"')
        ->assertDontSeeHtml('type="radio"')
        ->set('selectedAnswers', ['A', 'B'])
        ->call('saveSelection')
        ->assertHasNoErrors();

    Livewire::actingAs($leader)->test(QuizTeamGame::class, ['session' => $room->id])
        ->assertSee(__('ui.quiz_multiple_answer_hint'))
        ->assertSeeHtml('type="checkbox"')
        ->assertDontSeeHtml('type="radio"')
        ->set('finalAnswers', ['A', 'B'])
        ->call('finalizeAnswer')
        ->assertHasNoErrors();

    expect($room->fresh()->answer_selections)->toBe([$member->id => ['A', 'B']])
        ->and($room->fresh()->final_answers)->toBe(['A', 'B'])
        ->and($room->fresh()->score)->toBe(1);
});
