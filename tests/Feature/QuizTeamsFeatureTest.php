<?php

use App\Livewire\NotificationsMenu;
use App\Livewire\Quiz\Quiz as QuizPage;
use App\Livewire\Quiz\QuizTeamGame;
use App\Livewire\Quiz\QuizTeams;
use App\Models\ChatConnection;
use App\Models\ChatContactNickname;
use App\Models\Quiz;
use App\Models\QuizTeam;
use App\Models\QuizTeamSession;
use App\Models\User;
use App\Notifications\QuizTeamNotification;
use Illuminate\Support\Facades\DB;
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

it('shows a connected contact private nickname in quiz team rosters with their account name below', function () {
    $quiz = quizTeamFixture();
    $owner = User::factory()->create(['name' => 'Nama Pemilik']);
    $contact = User::factory()->create(['name' => 'Nama Asli']);
    ChatConnection::query()->create([
        'user_one_id' => min($owner->id, $contact->id),
        'user_two_id' => max($owner->id, $contact->id),
        'requested_by' => $owner->id,
        'status' => 'accepted',
    ]);
    ChatContactNickname::query()->create(['owner_id' => $owner->id, 'contact_id' => $contact->id, 'nickname' => 'Panggilan Privat']);
    $team = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $contact->id, 'name' => 'Tim Nama',
        'member_ids' => [$contact->id, $owner->id],
        'members' => [['id' => $contact->id, 'name' => $contact->name], ['id' => $owner->id, 'name' => $owner->name]],
        'invitee_ids' => [],
    ]);

    Livewire::actingAs($owner)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->assertSee('Panggilan Privat')
        ->assertSee('Nama Asli')
        ->assertSee($team->name);

    Livewire::actingAs($contact)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->assertDontSee('Panggilan Privat');
});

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

    $disbandNotification = $member->notifications()->where('data->title_key', 'quiz_team_notification_disbanded_title')->firstOrFail();
    expect(QuizTeam::query()->find($team->id))->toBeNull()
        ->and(QuizTeamSession::query()->find($session->id))->toBeNull()
        ->and($member->notifications()->where('data->title_key', 'quiz_team_notification_disbanded_title')->count())->toBe(1)
        ->and($disbandNotification->data['message_params'])->toMatchArray(['team' => 'Bintang', 'actor' => $leader->name]);

    $memberGame->call('pollRoom')->assertRedirect(route('quiz.teams.for', $quiz->id));

    Livewire::actingAs($member)->test(QuizTeamGame::class, ['session' => $session->id])
        ->assertRedirect(route('quiz'));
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

it('renders inline quiz images from the team question snapshot', function () {
    $imageIds = [
        '794ef271-e6a5-4603-a2ca-37d043547f0f',
        'ab330e77-c2f3-43f8-aa19-b5ca03abcad3',
        '7cc82c91-8b53-4f1d-a11a-4b23077fd0c8',
    ];
    $quiz = Quiz::query()->create([
        'user_id' => User::factory()->create()->id,
        'title' => 'Team image quiz',
        'duration_minutes' => 30,
        'questions' => [[
            'prompt' => 'Look @gambar',
            'choices' => ['A' => 'Wrong', 'B' => 'Right @gambar'],
            'answer' => 'B',
            'explanation' => 'Answer @gambar',
            '_images' => [
                'prompt' => [$imageIds[0]],
                'choices' => ['B' => [$imageIds[1]]],
                'explanation' => [$imageIds[2]],
            ],
        ]],
    ]);
    $leader = User::factory()->create();
    $team = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Picture team',
        'member_ids' => [$leader->id], 'members' => [['id' => $leader->id, 'name' => $leader->name]],
        'invitee_ids' => [],
    ]);
    $session = quizTeamSession($quiz, $team, $leader);
    $session->update(['final_answers' => ['B']]);

    $html = Livewire::actingAs($leader)->test(QuizTeamGame::class, ['session' => $session->id])
        ->assertSee('Look ')
        ->assertSee('Answer ')
        ->html();

    expect(substr_count($html, 'class="quiz-inline-image"'))->toBe(3);
    foreach ($imageIds as $imageId) {
        expect($html)->toContain(route('quiz.image.show', ['uuid' => $imageId]));
    }
});

it('notifies a member removed by the team leader', function () {
    $quiz = quizTeamFixture();
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $team = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Bintang',
        'member_ids' => [$leader->id, $member->id],
        'members' => [['id' => $leader->id, 'name' => $leader->name], ['id' => $member->id, 'name' => $member->name]],
        'invitee_ids' => [],
    ]);

    Livewire::actingAs($leader)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->assertSeeHtml('wire:click="removeMember('.$team->id.', '.$member->id.')"')
        ->call('removeMember', $team->id, $member->id)
        ->assertHasNoErrors();

    $notification = $member->notifications()->firstOrFail();
    expect($team->fresh()->member_ids)->not->toContain($member->id)
        ->and($notification->data['title_key'])->toBe('quiz_team_notification_removed_title')
        ->and($notification->data['message_params'])->toMatchArray(['team' => 'Bintang', 'actor' => $leader->name]);
});

it('lets a member leave after one minute if the leader has not started the quiz', function () {
    $quiz = quizTeamFixture();
    $leader = User::factory()->create();
    $member = User::factory()->create();
    ChatConnection::query()->create([
        'user_one_id' => min($leader->id, $member->id), 'user_two_id' => max($leader->id, $member->id),
        'requested_by' => $leader->id, 'status' => 'accepted',
    ]);
    $team = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Bintang',
        'member_ids' => [$leader->id], 'members' => [['id' => $leader->id, 'name' => $leader->name]],
        'invitee_ids' => [$member->id],
    ]);

    Livewire::actingAs($member)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->call('acceptInvitation', $team->id)
        ->assertHasNoErrors()
        ->assertRedirect(route('quiz.teams.for', $quiz->id));

    $joinedMember = collect($team->fresh()->members)->firstWhere('id', $member->id);
    expect($joinedMember['joined_at'])->not->toBeNull();

    Livewire::actingAs($member)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->call('leaveTeam', $team->id)
        ->assertHasErrors('teamLeave');
    expect($team->fresh()->member_ids)->toContain($member->id);

    $this->travel(61)->seconds();
    Livewire::actingAs($member)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->call('leaveTeam', $team->id)
        ->assertHasNoErrors()
        ->assertSee(__('ui.quiz_team_left'));

    expect($team->fresh()->member_ids)->not->toContain($member->id)
        ->and($leader->notifications()->where('data->title_key', 'quiz_team_notification_member_left_title')->exists())->toBeTrue();
});

it('keeps an accepted team member from leaving after the leader starts the quiz', function () {
    $quiz = quizTeamFixture();
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $team = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Bintang',
        'member_ids' => [$leader->id, $member->id],
        'members' => [
            ['id' => $leader->id, 'name' => $leader->name],
            ['id' => $member->id, 'name' => $member->name, 'joined_at' => now()->subMinutes(2)->toIso8601String()],
        ],
        'invitee_ids' => [],
    ]);
    quizTeamSession($quiz, $team, $leader);

    Livewire::actingAs($member)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->call('leaveTeam', $team->id)
        ->assertHasErrors('teamLeave');

    expect($team->fresh()->member_ids)->toContain($member->id);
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
    foreach (range(1, 2) as $attempt) {
        $invitee->notify(new QuizTeamNotification('invited', ['team' => $team->name, 'actor' => $leader->name, 'team_id' => (int) $team->id]));
    }

    Livewire::actingAs($invitee)->test(QuizPage::class)
        ->assertSee(__('ui.quiz_team_invitation_notice', ['count' => 1]));

    Livewire::actingAs($invitee)->test(QuizTeams::class)
        ->assertSee('Bintang')
        ->call('acceptInvitation', $team->id)
        ->assertRedirect(route('quiz.teams.for', $quiz->id));

    expect($team->fresh()->invitee_ids)->toBe([])
        ->and($team->fresh()->member_ids)->toContain($invitee->id)
        ->and(collect($team->fresh()->members)->pluck('id'))->toContain($invitee->id)
        ->and($invitee->notifications()->where('data->type', 'quiz_team_invitation')->whereNull('read_at')->count())->toBe(0);

    Livewire::actingAs($invitee)->test(NotificationsMenu::class)
        ->assertDontSee(__('ui.quiz_team_accept'))
        ->assertDontSee(__('ui.quiz_team_decline'));
});

it('marks a team invite notification as handled when the invitation is declined from the quiz page', function () {
    $quiz = quizTeamFixture();
    $leader = User::factory()->create();
    $invitee = User::factory()->create();
    $team = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Tim tolak',
        'member_ids' => [$leader->id], 'members' => [['id' => $leader->id, 'name' => $leader->name]],
        'invitee_ids' => [$invitee->id],
    ]);
    $invitee->notify(new QuizTeamNotification('invited', ['team' => $team->name, 'actor' => $leader->name, 'team_id' => (int) $team->id]));

    Livewire::actingAs($invitee)->test(QuizTeams::class)
        ->call('declineInvitation', $team->id)
        ->assertHasNoErrors();

    expect($team->fresh()->invitee_ids)->toBe([])
        ->and($invitee->unreadNotifications()->where('data->type', 'quiz_team_invitation')->count())->toBe(0);
});

it('automatically sends active team members from the team hub into the started session', function () {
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

    Livewire::actingAs($member)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->assertSee(__('ui.quiz_team_active_badge'))
        ->call('pollTeams')
        ->assertRedirect(route('quiz.team-games.show', $session->id));
});

it('automatically sends active team members to the session from the global menu while they are elsewhere', function () {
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

    Livewire::actingAs($member)->test(NotificationsMenu::class)
        ->call('pollNotifications')
        ->assertRedirect(route('quiz.team-games.show', $session->id));
});

it('keeps the quiz team icon tappable but shows the current team modal first', function () {
    $quiz = quizTeamFixture();
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $team = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Tim aktif',
        'member_ids' => [$leader->id, $member->id],
        'members' => [['id' => $leader->id, 'name' => $leader->name], ['id' => $member->id, 'name' => $member->name]],
        'invitee_ids' => [],
    ]);
    DB::table('quiz_participants')->insert(['quiz_id' => $quiz->id, 'user_id' => $member->id, 'created_at' => now()]);

    Livewire::actingAs($member)->test(QuizPage::class)
        ->assertSee(__('ui.quiz_team_already_active'))
        ->assertSeeHtml('wire:click="openQuizTeams('.$quiz->id.')"')
        ->call('openQuizTeams', $quiz->id)
        ->assertSet('showActiveTeamModal', true)
        ->assertSet('activeTeamId', $team->id)
        ->assertSee(__('ui.quiz_team_active_title'))
        ->assertSee('Tim aktif')
        ->assertSee(__('ui.quiz_team_see_active'))
        ->call('closeActiveTeamModal')
        ->assertSet('showActiveTeamModal', false);
});

it('opens a quiz team page directly when the user has no active team', function () {
    $quiz = quizTeamFixture();
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(QuizPage::class)
        ->call('openQuizTeams', $quiz->id)
        ->assertRedirect(route('quiz.teams.for', $quiz->id));
});

it('allows pending invitations from multiple teams but removes the user from invite lists after accepting one', function () {
    $quiz = quizTeamFixture();
    $firstLeader = User::factory()->create();
    $secondLeader = User::factory()->create();
    $invitee = User::factory()->create();
    foreach ([$firstLeader, $secondLeader] as $leader) {
        ChatConnection::query()->create([
            'user_one_id' => min($leader->id, $invitee->id),
            'user_two_id' => max($leader->id, $invitee->id),
            'requested_by' => $leader->id,
            'status' => 'accepted',
        ]);
    }
    $firstTeam = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $firstLeader->id, 'name' => 'Tim satu',
        'member_ids' => [$firstLeader->id], 'members' => [['id' => $firstLeader->id, 'name' => $firstLeader->name]],
        'invitee_ids' => [],
    ]);
    $secondTeam = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $secondLeader->id, 'name' => 'Tim dua',
        'member_ids' => [$secondLeader->id], 'members' => [['id' => $secondLeader->id, 'name' => $secondLeader->name]],
        'invitee_ids' => [],
    ]);

    Livewire::actingAs($firstLeader)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->set("inviteUserIds.{$firstTeam->id}", $invitee->id)
        ->call('inviteMember', $firstTeam->id)
        ->assertHasNoErrors();
    Livewire::actingAs($secondLeader)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->assertViewHas('availableContactsByTeam', fn ($contactsByTeam): bool => $contactsByTeam->get($secondTeam->id)->contains('id', $invitee->id))
        ->set("inviteUserIds.{$secondTeam->id}", $invitee->id)
        ->call('inviteMember', $secondTeam->id)
        ->assertHasNoErrors();
    expect($firstTeam->fresh()->invitee_ids)->toContain($invitee->id)
        ->and($secondTeam->fresh()->invitee_ids)->toContain($invitee->id);

    Livewire::actingAs($invitee)->test(QuizTeams::class)
        ->call('acceptInvitation', $firstTeam->id)
        ->assertHasNoErrors();

    expect($firstTeam->fresh()->member_ids)->toContain($invitee->id)
        ->and($secondTeam->fresh()->invitee_ids)->not->toContain($invitee->id)
        ->and($invitee->notifications()->where('data->title_key', 'quiz_team_notification_invited_title')->count())->toBe(2)
        ->and($firstLeader->notifications()->where('data->title_key', 'quiz_team_notification_accepted_title')->count())->toBe(1);

    Livewire::actingAs($secondLeader)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->assertViewHas('availableContactsByTeam', fn ($contactsByTeam): bool => ! $contactsByTeam->get($secondTeam->id)->contains('id', $invitee->id))
        ->set("inviteUserIds.{$secondTeam->id}", $invitee->id)
        ->call('inviteMember', $secondTeam->id)
        ->assertHasErrors("inviteUserIds.{$secondTeam->id}");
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
        ->assertRedirect(route('quiz.teams.for', $quiz->id));

    expect($invitedTeam->fresh()->member_ids)->toContain($member->id);
});

it('shows pending invites as name, waiting, and cancel and lets only the leader cancel them', function () {
    $quiz = quizTeamFixture();
    $leader = User::factory()->create();
    $invitee = User::factory()->create();
    $team = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Bintang',
        'member_ids' => [$leader->id], 'members' => [['id' => $leader->id, 'name' => $leader->name]],
        'invitee_ids' => [$invitee->id],
    ]);
    $invitee->notify(new QuizTeamNotification('invited', ['team' => $team->name, 'actor' => $leader->name, 'team_id' => (int) $team->id]));

    Livewire::actingAs($leader)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->assertSee($invitee->name)
        ->assertSee(__('ui.quiz_team_invite_pending'))
        ->assertSee(__('ui.quiz_team_cancel_invite'))
        ->assertSeeHtml('wire:target="cancelInvitation('.$team->id.', '.$invitee->id.')" class="shrink-0 font-semibold text-red-700')
        ->call('cancelInvitation', $team->id, $invitee->id)
        ->assertHasNoErrors()
        ->assertSee(__('ui.quiz_team_invite_canceled'));

    expect($team->fresh()->invitee_ids)->toBe([])
        ->and($invitee->notifications()->count())->toBe(0);
});

it('does not allow canceling a pending invite after the team quiz starts', function () {
    $quiz = quizTeamFixture();
    $leader = User::factory()->create();
    $invitee = User::factory()->create();
    $team = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Bintang',
        'member_ids' => [$leader->id], 'members' => [['id' => $leader->id, 'name' => $leader->name]],
        'invitee_ids' => [$invitee->id],
    ]);
    quizTeamSession($quiz, $team, $leader);

    Livewire::actingAs($leader)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->call('cancelInvitation', $team->id, $invitee->id)
        ->assertHasErrors('team');

    expect($team->fresh()->invitee_ids)->toContain($invitee->id);
});

it('lets the leader delete an unplayed team but preserves a team after a game starts', function () {
    $quiz = quizTeamFixture();
    $leader = User::factory()->create();
    $invitee = User::factory()->create();
    $emptyTeam = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Kosong',
        'member_ids' => [$leader->id], 'members' => [['id' => $leader->id, 'name' => $leader->name]],
        'invitee_ids' => [$invitee->id],
    ]);
    $invitee->notify(new QuizTeamNotification('invited', ['team' => $emptyTeam->name, 'actor' => $leader->name, 'team_id' => (int) $emptyTeam->id]));

    Livewire::actingAs($leader)->test(QuizTeams::class, ['quiz' => $quiz->id])
        ->assertSeeHtml('x-show="open" x-cloak role="menu"')
        ->assertSeeHtml('wire:click="requestDeleteTeam('.$emptyTeam->id.')"')
        ->call('requestDeleteTeam', $emptyTeam->id)
        ->assertSet('pendingDeleteTeamId', $emptyTeam->id)
        ->assertSee(__('ui.quiz_team_delete_confirm'))
        ->assertSee('fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4', false)
        ->assertSee('max-h-[calc(100dvh-2rem)] w-full max-w-[430px] space-y-4 overflow-y-auto rounded-3xl bg-white p-5 shadow-2xl', false)
        ->call('cancelDeleteTeam')
        ->assertSet('pendingDeleteTeamId', null)
        ->call('requestDeleteTeam', $emptyTeam->id)
        ->call('deleteTeam')
        ->assertHasNoErrors()
        ->assertSee(__('ui.quiz_team_deleted'));
    expect(QuizTeam::query()->find($emptyTeam->id))->toBeNull()
        ->and($invitee->unreadNotifications()->count())->toBe(1)
        ->and($invitee->notifications()->where('data->title_key', 'quiz_team_notification_disbanded_title')->exists())->toBeTrue();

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
    $quiz->questions = [
        [...$quiz->questions[0], 'explanation' => 'Pembahasan pertama.'],
        ['prompt' => 'Soal kedua?', 'choices' => ['A' => 'Salah', 'B' => 'Benar'], 'answer' => 'B'],
    ];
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

    Livewire::actingAs($leader)->test(QuizTeamGame::class, ['session' => $room->id])
        ->assertDontSee(__('ui.quiz_team_submit_choice'))
        ->assertDontSee(__('ui.quiz_team_your_choice'))
        ->assertDontSee('quiz-choice-correct', false)
        ->assertDontSee('quiz-choice-incorrect', false)
        ->assertSee(__('ui.quiz_team_final_answer'))
        ->assertSee(__('ui.quiz_team_choices'))
        ->assertSee('quiz-choice-card', false)
        ->assertSee($leader->name)
        ->assertSee(__('ui.quiz_team_waiting_choice'))
        ->call('saveSelection')
        ->assertForbidden();

    Livewire::actingAs($member)->test(QuizTeamGame::class, ['session' => $room->id])
        ->assertSee(__('ui.quiz_team_submit_choice'))
        ->assertSeeHtml('type="radio"')
        ->assertSee('quiz-choice-card', false)
        ->assertDontSee('quiz-choice-correct', false)
        ->assertDontSee('quiz-choice-incorrect', false)
        ->set('selectedSingleAnswer', 'A')
        ->set('selectedAnswers', ['A', 'B'])
        ->call('saveSelection')
        ->assertHasNoErrors();

    $leaderGame = Livewire::actingAs($leader)->test(QuizTeamGame::class, ['session' => $room->id]);
    $leaderGame
        ->assertSeeHtml('type="radio"')
        ->assertSeeHtml('wire:click="finalizeAnswer"')
        ->assertSee(__('ui.quiz_team_finalize'))
        ->set('finalSingleAnswer', 'A')
        ->set('finalAnswers', ['A', 'B'])
        ->call('finalizeAnswer')
        ->assertHasNoErrors()
        ->assertSeeHtml('wire:click="nextQuestion"')
        ->assertSee(__('ui.quiz_next'))
        ->assertSee('quiz-choice-incorrect', false)
        ->assertSee('quiz-choice-correct', false)
        ->assertSee('quiz-choice-card', false)
        ->assertSee('data-answer-feedback="incorrect"', false)
        ->assertSee('data-answer-feedback="correct"', false);

    $leaderHtml = $leaderGame->html();
    $nextButtonPosition = strpos($leaderHtml, 'wire:click="nextQuestion"');
    $answerKeyPosition = strpos($leaderHtml, __('ui.quiz_answer_key'));
    $explanationPosition = strpos($leaderHtml, 'Pembahasan pertama.');
    expect($nextButtonPosition)->not->toBeFalse()
        ->and($answerKeyPosition)->not->toBeFalse()
        ->and($explanationPosition)->not->toBeFalse()
        ->and($nextButtonPosition)->toBeLessThan($answerKeyPosition)
        ->and($answerKeyPosition)->toBeLessThan($explanationPosition);

    Livewire::actingAs($member)->test(QuizTeamGame::class, ['session' => $room->id])
        ->assertSee('quiz-choice-incorrect', false)
        ->assertSee('quiz-choice-correct', false)
        ->assertSee('data-answer-feedback="incorrect"', false)
        ->assertSee('data-answer-feedback="correct"', false);

    expect($room->fresh()->answer_selections)->toBe([$member->id => ['A']])
        ->and($room->fresh()->final_answers)->toBe(['A']);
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
        ->assertSee('wire:key="team-'.$room->id.'-question-0-choice-A"', false)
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
        ->assertHasNoErrors()
        ->assertSee('quiz-choice-correct', false)
        ->assertDontSee('data-answer-feedback="incorrect"', false);

    expect($room->fresh()->answer_selections)->toBe([$member->id => ['A', 'B']])
        ->and($room->fresh()->final_answers)->toBe(['A', 'B'])
        ->and($room->fresh()->score)->toBe(1);
});

it('shows team correction colors for numeric original choice IDs', function () {
    $quiz = quizTeamFixture();
    $quiz->questions = [[
        'prompt' => 'Pilih jawaban.',
        'choices' => ['1' => 'Pilihan salah', '2' => 'Pilihan benar'],
        'answers' => ['2'],
    ]];
    $quiz->save();
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $team = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Angka',
        'member_ids' => [$leader->id, $member->id],
        'members' => [['id' => $leader->id, 'name' => $leader->name], ['id' => $member->id, 'name' => $member->name]],
        'invitee_ids' => [],
    ]);
    $room = quizTeamSession($quiz, $team, $leader);

    Livewire::actingAs($leader)->test(QuizTeamGame::class, ['session' => $room->id])
        ->set('finalSingleAnswer', '1')
        ->call('finalizeAnswer')
        ->assertHasNoErrors()
        ->assertSee('quiz-choice-incorrect', false)
        ->assertSee('quiz-choice-correct', false)
        ->assertSee('data-answer-feedback="incorrect"', false)
        ->assertSee('data-answer-feedback="correct"', false);
});
