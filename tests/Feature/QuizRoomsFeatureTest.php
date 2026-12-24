<?php

use App\Livewire\Quiz\Quiz as QuizLibrary;
use App\Livewire\Quiz\QuizRoomPage;
use App\Livewire\Quiz\QuizRooms;
use App\Livewire\Quiz\QuizTeamGame;
use App\Livewire\Quiz\QuizTeams;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizRoom;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;
use Livewire\Livewire;

it('registers quiz pages under their established Livewire names', function () {
    foreach ([
        QuizLibrary::class => 'quiz',
        QuizRoomPage::class => 'quiz-room-page',
        QuizRooms::class => 'quiz-rooms',
        QuizTeams::class => 'quiz-teams',
        QuizTeamGame::class => 'quiz-team-game',
    ] as $component => $name) {
        expect(app('livewire.finder')->normalizeName($component))->toBe($name);
    }
});

function roomQuiz(User $owner, string $title = 'Room quiz'): Quiz
{
    return Quiz::query()->create([
        'user_id' => $owner->id,
        'title' => $title,
        'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
        'duration_minutes' => 30,
    ]);
}

function makeQuizRoom(Quiz $quiz, User $creator, array $overrides = []): QuizRoom
{
    return QuizRoom::query()->create($overrides + [
        'uuid' => (string) Str::uuid(),
        'quiz_id' => $quiz->id,
        'creator_id' => $creator->id,
        'name' => 'Study room',
        'starts_at' => now()->subMinute(),
        'ends_at' => now()->addHour(),
        'leaderboard_visibility' => 'all_joined',
        'result_visibility' => 'none',
    ]);
}

it('creates unique rooms from quizzes owned by another user', function () {
    $owner = User::factory()->create();
    $creator = User::factory()->create();
    $quiz = roomQuiz($owner);

    $component = Livewire::actingAs($creator)->test(QuizRooms::class, ['quiz' => $quiz->id])
        ->set('name', 'Class A')
        ->set('welcomeMessage', 'Welcome')
        ->set('startsAt', now()->addHour()->format('Y-m-d\TH:i'))
        ->set('endsAt', now()->addHours(2)->format('Y-m-d\TH:i'))
        ->call('saveRoom')
        ->assertHasNoErrors();

    $room = QuizRoom::query()->firstOrFail();
    expect($room->creator_id)->toBe($creator->id)
        ->and($room->quiz_id)->toBe($quiz->id)
        ->and(Str::isUuid($room->uuid))->toBeTrue()
        ->and(QuizRoom::query()->where('uuid', '!=', $room->uuid)->exists())->toBeFalse();

    Livewire::actingAs($creator)->test(QuizRooms::class, ['quiz' => $quiz->id])
        ->set('name', 'Class B')->set('startsAt', now()->addHour()->format('Y-m-d\TH:i'))
        ->set('endsAt', now()->addHours(2)->format('Y-m-d\TH:i'))->call('saveRoom');
    expect(QuizRoom::query()->distinct('uuid')->count('uuid'))->toBe(2);
});

it('interprets room schedules in the configured display timezone and stores the matching UTC instant', function () {
    config(['app.timezone' => 'UTC', 'app.display_timezone' => 'Asia/Jakarta']);
    $creator = User::factory()->create();
    $quiz = roomQuiz($creator);
    $startsAt = now('Asia/Jakarta')->addDays(2)->setTime(9, 0);
    $endsAt = $startsAt->copy()->addHour();

    Livewire::actingAs($creator)->test(QuizRooms::class, ['quiz' => $quiz->id])
        ->set('name', 'Timezone room')
        ->set('startsAt', $startsAt->format('Y-m-d\TH:i'))
        ->set('endsAt', $endsAt->format('Y-m-d\TH:i'))
        ->call('saveRoom')->assertHasNoErrors();

    $room = QuizRoom::query()->firstOrFail();
    expect($room->starts_at->equalTo($startsAt->copy()->utc()))->toBeTrue()
        ->and($room->ends_at->equalTo($endsAt->copy()->utc()))->toBeTrue();

    Livewire::actingAs($creator)->test(QuizRooms::class)
        ->assertSee($startsAt->format('d/m/Y 09.00'))
        ->assertSee($endsAt->format('d/m/Y 10.00'));
});

it('shows the private room action on another users quiz while keeping edit and delete owner-only', function () {
    $owner = User::factory()->create();
    $viewer = User::factory()->create();
    $quiz = roomQuiz($owner, 'Shared quiz');

    Livewire::actingAs($viewer)->test(QuizLibrary::class)->set('quizSearch', $quiz->title)
        ->assertSee(route('quiz.rooms.create', $quiz->id))
        ->assertSee(__('ui.quiz_room_create'))
        ->assertDontSee(__('ui.quiz_edit'))
        ->assertDontSee(__('ui.quiz_delete'));
});

it('filters room lists to unexpired created rooms and active unfinished joined rooms with view all access', function () {
    $creator = User::factory()->create();
    $member = User::factory()->create();
    $otherCreator = User::factory()->create();
    $quiz = roomQuiz($creator);
    $otherQuiz = roomQuiz($otherCreator);
    $createdCurrent = makeQuizRoom($quiz, $creator, ['name' => 'Created current']);
    $createdUpcoming = makeQuizRoom($quiz, $creator, ['name' => 'Created upcoming', 'starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2)]);
    $createdExpired = makeQuizRoom($quiz, $creator, ['name' => 'Created expired', 'ends_at' => now()->subSecond()]);
    $joinedActive = makeQuizRoom($otherQuiz, $otherCreator, ['name' => 'Joined active unfinished']);
    $joinedUpcoming = makeQuizRoom($otherQuiz, $otherCreator, ['name' => 'Joined upcoming', 'starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2)]);
    $joinedCompleted = makeQuizRoom($otherQuiz, $otherCreator, ['name' => 'Joined active completed']);
    $joinedEnded = makeQuizRoom($otherQuiz, $otherCreator, ['name' => 'Joined ended', 'ends_at' => now()->subSecond()]);
    foreach ([$joinedActive, $joinedUpcoming, $joinedCompleted, $joinedEnded] as $room) {
        $room->members()->attach($member->id, ['joined_at' => now()]);
    }
    QuizAttempt::query()->create(['quiz_id' => $otherQuiz->id, 'quiz_room_id' => $joinedCompleted->id, 'user_id' => $member->id, 'score' => 1, 'total_questions' => 1, 'status' => 'completed']);

    $component = Livewire::actingAs($creator)->test(QuizRooms::class)
        ->assertSee($createdCurrent->name)->assertSee($createdUpcoming->name)->assertDontSee($createdExpired->name);
    $component->call('openAllCreatedRooms')->assertSee($createdExpired->name)
        ->assertSeeHtml('role="dialog"')
        ->assertSee($createdCurrent->name)
        ->call('closeAllCreatedRooms')->assertDontSee($createdExpired->name);

    $component = Livewire::actingAs($member)->test(QuizRooms::class)
        ->assertSee($joinedActive->name)
        ->assertDontSee($joinedUpcoming->name)->assertDontSee($joinedCompleted->name)->assertDontSee($joinedEnded->name);
    $component->call('openAllJoinedRooms')->assertSeeHtml('aria-labelledby="joined-rooms-layer-title"')
        ->assertSee($joinedUpcoming->name)->assertSee($joinedCompleted->name)->assertSee($joinedEnded->name);
});

it('paginates the created and joined room lists independently', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $otherOwner = User::factory()->create();
    $ownedQuiz = roomQuiz($owner, 'Owned quiz');
    $joinedQuiz = roomQuiz($otherOwner, 'Joined quiz');
    $createdRooms = collect(range(1, 12))->map(fn (int $number): QuizRoom => makeQuizRoom($ownedQuiz, $owner, ['name' => 'Owned room '.sprintf('%02d', $number)]));
    $joinedRooms = collect(range(1, 12))->map(function (int $number) use ($joinedQuiz, $otherOwner, $member, $owner): QuizRoom {
        $room = makeQuizRoom($joinedQuiz, $otherOwner, ['name' => 'Joined room '.sprintf('%02d', $number)]);
        $room->members()->attach($member->id, ['joined_at' => now()]);
        $room->members()->attach($owner->id, ['joined_at' => now()]);

        return $room;
    });

    $component = Livewire::actingAs($owner)->test(QuizRooms::class)
        ->assertSeeHtml('wire:click="gotoPage(2, \'createdPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(2, \'joinedPage\')"');
    $component->call('gotoPage', 2, 'createdPage')
        ->assertSeeHtml('wire:key="created-room-'.$createdRooms[1]->id.'"')
        ->assertDontSeeHtml('wire:key="created-room-'.$createdRooms[11]->id.'"')
        ->call('gotoPage', 2, 'joinedPage')
        ->assertSeeHtml('wire:key="created-room-'.$createdRooms[1]->id.'"')
        ->assertSeeHtml('wire:key="joined-room-'.$joinedRooms[1]->id.'"')
        ->assertDontSeeHtml('wire:key="joined-room-'.$joinedRooms[11]->id.'"');

    Livewire::actingAs($member)->test(QuizRooms::class)
        ->assertSeeHtml('wire:click="gotoPage(2, \'joinedPage\')"')
        ->call('gotoPage', 2, 'joinedPage')
        ->assertSeeHtml('wire:key="joined-room-'.$joinedRooms[1]->id.'"')
        ->assertDontSeeHtml('wire:key="joined-room-'.$joinedRooms[11]->id.'"');
});

it('keeps the room join form collapsed until its icon is selected', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(QuizLibrary::class)
        ->assertSee(__('ui.quiz_room_join'))
        ->assertSeeHtml('data-quiz-action-icon="team"')
        ->assertSeeHtml('data-quiz-action-icon="room"')
        ->assertDontSeeHtml('id="quiz-room-token"')
        ->call('toggleImportPanel', 'room')
        ->assertSeeHtml('id="quiz-room-token"')
        ->assertSee(__('ui.quiz_room_join_hint'));
});

it('shows the number of active rooms the user has not completed on the room icon', function () {
    $creator = User::factory()->create();
    $member = User::factory()->create();
    $quiz = roomQuiz($creator);
    $room = makeQuizRoom($quiz, $creator);
    $room->members()->attach($member->id, ['joined_at' => now()]);

    $component = Livewire::actingAs($member)->test(QuizLibrary::class)
        ->assertSeeHtml('data-room-unfinished-count="1"');

    $component->call('toggleImportPanel', 'room')->assertSeeHtml('data-room-unfinished-count="1"');
    expect(substr_count($component->html(), 'data-room-unfinished-count="1"'))->toBe(2);

    QuizAttempt::query()->create([
        'quiz_id' => $quiz->id,
        'quiz_room_id' => $room->id,
        'user_id' => $member->id,
        'score' => 1,
        'total_questions' => 1,
        'status' => 'completed',
    ]);

    $component->call('toggleImportPanel', 'room')->assertDontSeeHtml('data-room-unfinished-count=');
});

it('validates the room schedule and accepts room invitations by URL or UUID', function () {
    $creator = User::factory()->create();
    $member = User::factory()->create();
    $quiz = roomQuiz($creator);
    $room = makeQuizRoom($quiz, $creator, ['starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2)]);

    Livewire::actingAs($creator)->test(QuizRooms::class, ['quiz' => $quiz->id])
        ->set('name', 'Invalid')->set('startsAt', now()->addHours(2)->format('Y-m-d\TH:i'))
        ->set('endsAt', now()->addHour()->format('Y-m-d\TH:i'))->call('saveRoom')->assertHasErrors('endsAt');

    Livewire::actingAs($member)->test(QuizLibrary::class)
        ->set('roomInput', $room->uuid)->call('joinRoom')->assertRedirect(route('quiz.room.show', $room->uuid));
    Livewire::actingAs($member)->test(QuizLibrary::class)
        ->set('roomInput', route('quiz.room.show', $room->uuid))->call('joinRoom')->assertRedirect(route('quiz.room.show', $room->uuid));

    Livewire::actingAs($member)->test(QuizRoomPage::class, ['uuid' => $room->uuid])->assertSee($room->name);
    Livewire::actingAs($member)->test(QuizRoomPage::class, ['uuid' => $room->uuid])->assertSee($room->name);
    expect($room->members()->whereKey($member->id)->count())->toBe(1);
});

it('returns guests to the room after login and hides ended joined rooms but keeps direct links available', function () {
    $creator = User::factory()->create(['email' => 'room-owner@example.test']);
    $member = User::factory()->create(['email' => 'room-member@example.test', 'password' => bcrypt('password')]);
    $quiz = roomQuiz($creator);
    $room = makeQuizRoom($quiz, $creator);

    $this->get(route('quiz.room.show', $room->uuid))->assertRedirect(route('login'));
    $this->post(route('login.store'), ['email' => $member->email, 'password' => 'password'])->assertRedirect(route('quiz.room.show', $room->uuid));
    $this->get(route('quiz.room.show', $room->uuid))->assertOk();
    expect($room->members()->whereKey($member->id)->exists())->toBeTrue();

    $room->update(['ends_at' => now()->subSecond()]);
    Livewire::actingAs($member)->test(QuizRooms::class)->assertDontSee($room->name);
    Livewire::actingAs($member)->test(QuizRoomPage::class, ['uuid' => $room->uuid])->assertSee(__('ui.quiz_room_status_ended'))
        ->call('startQuiz')->assertSet('showEndedDialog', true);
});

it('provides a direct link from the room home back to the quiz home', function () {
    $creator = User::factory()->create();
    $quiz = roomQuiz($creator);
    $room = makeQuizRoom($quiz, $creator);

    Livewire::actingAs($creator)->test(QuizRoomPage::class, ['uuid' => $room->uuid])
        ->assertSee(route('quiz'))
        ->assertSee(__('ui.quiz_room_quiz_home'));
});

it('shows room start and end times in human relative format with exact dates in titles', function () {
    $creator = User::factory()->create();
    $quiz = roomQuiz($creator);
    $room = makeQuizRoom($quiz, $creator, [
        'starts_at' => now()->subHours(2),
        'ends_at' => now()->addDay(),
    ]);
    $startsAt = $room->starts_at->timezone(config('app.display_timezone', 'Asia/Jakarta'));
    $endsAt = $room->ends_at->timezone(config('app.display_timezone', 'Asia/Jakarta'));
    $startsDate = $startsAt->locale(app()->getLocale())->translatedFormat('H:i d M Y');
    $endsDate = $endsAt->locale(app()->getLocale())->translatedFormat('H:i d M Y');

    Livewire::actingAs($creator)->test(QuizRoomPage::class, ['uuid' => $room->uuid])
        ->assertSeeHtml('class="grid grid-cols-2 items-center gap-3"')
        ->assertSeeInOrder([
            __('ui.quiz_room_quiz'),
            __('ui.quiz_room_status_active'),
            $quiz->title,
            __('ui.quiz_created_by', ['name' => $creator->name]),
        ])
        ->assertSee($startsAt->diffForHumans())
        ->assertSee(__('ui.quiz_room_future_time', ['time' => $endsAt->diffForHumans(now(), CarbonInterface::DIFF_ABSOLUTE)]))
        ->assertSeeHtml('data-quiz-room-countdown')
        ->assertSee(__('ui.quiz_room_starts_in'))
        ->assertSee(__('ui.quiz_room_ends_in'))
        ->assertSee($startsDate)
        ->assertSee($endsDate)
        ->assertSeeHtml('title="'.$startsDate.'"')
        ->assertSeeHtml('title="'.$endsDate.'"');
});

it('does not restore a completed room attempt over the quiz home', function () {
    $creator = User::factory()->create();
    $member = User::factory()->create();
    $quiz = roomQuiz($creator, 'Room result quiz');
    $room = makeQuizRoom($quiz, $creator);
    $room->members()->attach($member->id, ['joined_at' => now()]);
    $attempt = QuizAttempt::query()->create([
        'quiz_id' => $quiz->id,
        'quiz_room_id' => $room->id,
        'user_id' => $member->id,
        'score' => 1,
        'total_questions' => 1,
        'status' => 'completed',
    ]);
    $progressKey = 'quiz.solo-progress.'.$member->id;
    session()->put($progressKey, [
        'activeQuizId' => $quiz->id,
        'activeAttemptId' => $attempt->id,
        'activeRoomId' => $room->id,
        'quizFinished' => true,
    ]);

    Livewire::actingAs($member)->test(QuizLibrary::class)
        ->assertSee(__('ui.quiz_room_join'))
        ->assertDontSee(__('ui.quiz_finished'));

    expect(session()->has($progressKey))->toBeFalse();
});

it('isolates each room leaderboard and enforces result visibility on the server', function () {
    $creator = User::factory()->create();
    $memberA = User::factory()->create();
    $memberB = User::factory()->create();
    $memberAOther = User::factory()->create();
    $quiz = roomQuiz($creator);
    $roomA = makeQuizRoom($quiz, $creator, ['result_visibility' => 'none']);
    $roomB = makeQuizRoom($quiz, $creator);
    $roomA->members()->attach($memberA->id, ['joined_at' => now()]);
    $roomA->members()->attach($memberAOther->id, ['joined_at' => now()]);
    $roomB->members()->attach($memberB->id, ['joined_at' => now()]);
    $attemptA = QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'quiz_room_id' => $roomA->id, 'user_id' => $memberA->id, 'score' => 1, 'total_questions' => 1, 'status' => 'completed']);
    $attemptAOther = QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'quiz_room_id' => $roomA->id, 'user_id' => $memberAOther->id, 'score' => 0, 'total_questions' => 1, 'status' => 'completed']);
    QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'quiz_room_id' => $roomB->id, 'user_id' => $memberB->id, 'score' => 0, 'total_questions' => 1, 'status' => 'completed']);
    QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'user_id' => $creator->id, 'score' => 1, 'total_questions' => 1, 'status' => 'completed']);

    Livewire::actingAs($memberA)->test(QuizRoomPage::class, ['uuid' => $roomA->uuid])
        ->assertSee($memberA->name)->assertDontSee($memberB->name)
        ->assertSeeHtml('wire:click="showAttemptResult('.$attemptA->id.')"')
        ->assertDontSeeHtml('wire:click="showAttemptResult('.$attemptAOther->id.')"')
        ->call('showAttemptResult', $attemptA->id)->assertSet('selectedAttemptId', $attemptA->id);
    Livewire::actingAs($memberB)->test(QuizRoomPage::class, ['uuid' => $roomB->uuid])
        ->assertSee($memberB->name)->assertDontSee($memberA->name);
    Livewire::actingAs($memberB)->test(QuizRoomPage::class, ['uuid' => $roomA->uuid])
        ->call('showAttemptResult', $attemptA->id)->assertForbidden();
    Livewire::actingAs($creator)->test(QuizLibrary::class)->call('showQuizRanking', $quiz->id)
        ->assertDontSee($memberA->name)->assertDontSee($memberB->name);
});

it('rejects room starts before the schedule and uses the existing quiz attempt engine in the room', function () {
    $creator = User::factory()->create();
    $member = User::factory()->create();
    $quiz = roomQuiz($creator);
    $room = makeQuizRoom($quiz, $creator, ['starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2)]);
    $room->members()->attach($member->id, ['joined_at' => now()]);

    Livewire::actingAs($member)->test(QuizRoomPage::class, ['uuid' => $room->uuid])
        ->call('startQuiz')->assertForbidden();

    $room->update(['starts_at' => now()->subMinute(), 'ends_at' => now()->addHour()]);
    Livewire::actingAs($member)->test(QuizLibrary::class)
        ->set('roomToken', $room->uuid)->call('startQuiz', $quiz->id)->call('beginQuiz')
        ->set('selectedAnswer', 'A')->call('submitAnswer')->call('nextQuestion')->assertHasNoErrors();
    $attempt = QuizAttempt::query()->where('quiz_room_id', $room->id)->where('user_id', $member->id)->firstOrFail();
    expect($attempt->status)->toBe('completed')
        ->and($attempt->duration_seconds)->toBeInt()
        ->and($attempt->result_snapshot['questions'][0]['selected_answers'])->toBe(['A']);
});

it('returns to the room when cancelling its quiz summary', function () {
    $participant = User::factory()->create();
    $creator = User::factory()->create();
    $quiz = roomQuiz($creator, 'Ringkasan room');
    $room = makeQuizRoom($quiz, $creator);
    $room->members()->attach($participant->id);

    Livewire::actingAs($participant)->test(QuizLibrary::class, ['roomToken' => $room->uuid, 'startFromRoom' => true])
        ->assertSet('pendingQuizId', $quiz->id)
        ->assertSet('pendingRoomId', $room->id)
        ->call('cancelQuizIntro')
        ->assertRedirect(route('quiz.room.show', $room->uuid));
});

it('allows each member to complete a room quiz only once', function () {
    $creator = User::factory()->create();
    $member = User::factory()->create();
    $quiz = roomQuiz($creator);
    $room = makeQuizRoom($quiz, $creator);
    $room->members()->attach($member->id, ['joined_at' => now()]);
    QuizAttempt::query()->create([
        'quiz_id' => $quiz->id,
        'quiz_room_id' => $room->id,
        'user_id' => $member->id,
        'score' => 1,
        'total_questions' => 1,
        'status' => 'completed',
    ]);

    Livewire::actingAs($member)->test(QuizRoomPage::class, ['uuid' => $room->uuid])
        ->assertDontSeeHtml('wire:click="startQuiz"')
        ->assertSee(__('ui.quiz_room_status_completed'));

    Livewire::actingAs($member)->test(QuizLibrary::class)
        ->set('roomToken', $room->uuid)
        ->call('startQuiz', $quiz->id)
        ->assertStatus(409);
});

it('lets the room owner reset a completed member from the status badge only', function () {
    $quizOwner = User::factory()->create();
    $roomOwner = User::factory()->create();
    $member = User::factory()->create();
    $quiz = roomQuiz($quizOwner);
    $room = makeQuizRoom($quiz, $roomOwner);
    $otherRoom = makeQuizRoom($quiz, $roomOwner);
    $room->members()->attach($member->id, ['joined_at' => now()]);
    $otherRoom->members()->attach($member->id, ['joined_at' => now()]);
    $pendingMember = User::factory()->create();
    $room->members()->attach($pendingMember->id, ['joined_at' => now()]);
    $roomAttempt = QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'quiz_room_id' => $room->id, 'user_id' => $member->id, 'score' => 1, 'total_questions' => 1, 'status' => 'completed']);
    $otherRoomAttempt = QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'quiz_room_id' => $otherRoom->id, 'user_id' => $member->id, 'score' => 0, 'total_questions' => 1, 'status' => 'completed']);
    $normalAttempt = QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'user_id' => $member->id, 'score' => 1, 'total_questions' => 1, 'status' => 'completed']);

    Livewire::actingAs($member)->test(QuizRoomPage::class, ['uuid' => $room->uuid])
        ->assertDontSee(__('ui.quiz_room_reset_member'))
        ->call('resetMemberProgress', $member->id)->assertNotFound();

    $ownerPage = Livewire::actingAs($roomOwner)->test(QuizRoomPage::class, ['uuid' => $room->uuid])
        ->assertSee(__('ui.quiz_room_reset_member'))
        ->assertSeeHtml('data-room-member-completed="'.$member->id.'"')
        ->assertSeeHtml('x-show="resetOptionsOpen"')
        ->assertSeeHtml('role="menuitem"')
        ->assertDontSeeHtml('data-room-member-completed="'.$pendingMember->id.'"')
        ->assertDontSeeHtml('wire:click="resetMemberProgress('.$pendingMember->id.')"');

    $ownerPage
        ->call('resetMemberProgress', $member->id)
        ->assertSee(__('ui.quiz_room_member_progress_reset'));

    Livewire::actingAs($roomOwner)->test(QuizRoomPage::class, ['uuid' => $room->uuid])
        ->call('resetMemberProgress', $pendingMember->id)
        ->assertNotFound();

    expect(QuizAttempt::query()->whereKey($roomAttempt->id)->exists())->toBeFalse()
        ->and(QuizAttempt::query()->whereKey($otherRoomAttempt->id)->exists())->toBeTrue()
        ->and(QuizAttempt::query()->whereKey($normalAttempt->id)->exists())->toBeTrue();

    Livewire::actingAs($member)->test(QuizRoomPage::class, ['uuid' => $room->uuid])
        ->assertSeeHtml('wire:click="startQuiz"');
});

it('groups room management and deletion under the room card more menu', function () {
    $creator = User::factory()->create();
    $quiz = roomQuiz($creator);
    $room = makeQuizRoom($quiz, $creator);
    $shareText = __('ui.quiz_room_share_text', ['name' => $room->name, 'url' => route('quiz.room.show', $room->uuid), 'uuid' => $room->uuid]);
    expect($shareText)->toContain('Link: '.route('quiz.room.show', $room->uuid))
        ->toContain('UUID: '.$room->uuid)
        ->toContain("\nLink: ");
    expect($shareText)->not->toContain('\\n');

    Livewire::actingAs($creator)->test(QuizRooms::class)
        ->assertSeeHtml('aria-haspopup="menu"')
        ->assertSeeHtml('grid-cols-[minmax(0,1fr)_auto]')
        ->assertSeeHtml('aria-label="'.__('ui.quiz_room_share').'"')
        ->assertSee('navigator.share', false)
        ->assertSee('navigator.clipboard.writeText(text)', false)
        ->assertSee('button-icon-primary', false)
        ->assertSeeHtml('x-show="menuOpen"')
        ->assertSee(route('quiz.room.manage', $room->uuid))
        ->assertSee(__('ui.quiz_room_manage'))
        ->assertSee(__('ui.quiz_room_delete'))
        ->assertSee(__('ui.quiz_room_share'));

    expect(__('ui.quiz_room_reset_member'))->toBe('Reset');
});

it('paginates room participants and leaderboard and places my result above them', function () {
    $creator = User::factory()->create(['name' => 'Room owner']);
    $quiz = roomQuiz($creator);
    $room = makeQuizRoom($quiz, $creator, ['leaderboard_visibility' => 'all_joined']);
    $members = collect(range(1, 12))->map(function (int $number) use ($room, $quiz): User {
        $member = User::factory()->create(['name' => sprintf('Participant %02d', $number)]);
        $room->members()->attach($member->id, ['joined_at' => now()]);
        QuizAttempt::query()->create([
            'quiz_id' => $quiz->id,
            'quiz_room_id' => $room->id,
            'user_id' => $member->id,
            'score' => 1,
            'total_questions' => 1,
            'status' => 'completed',
        ]);

        return $member;
    });
    QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'quiz_room_id' => $room->id, 'user_id' => $creator->id, 'score' => 1, 'total_questions' => 1, 'status' => 'completed']);

    $participantIds = $members->keyBy('name')->map(fn (User $member): int => $member->id);
    $component = Livewire::actingAs($creator)->test(QuizRoomPage::class, ['uuid' => $room->uuid])
        ->assertSee(__('ui.quiz_room_my_result'))
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 5, 'total' => 13, 'items' => __('ui.quiz_pagination_items_participants')]))
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 5, 'total' => 13, 'items' => __('ui.quiz_pagination_items_leaderboard')]))
        ->assertSeeHtml('wire:key="room-member-'.$participantIds['Participant 01'].'"')
        ->assertDontSeeHtml('wire:key="room-member-'.$participantIds['Participant 12'].'"')
        ->assertSeeHtml('wire:click="gotoPage(2, \'membersPage\')"')
        ->assertSeeHtml('wire:click="gotoPage(2, \'leaderboardPage\')"');

    $html = $component->html();
    expect(strpos($html, __('ui.quiz_room_my_result')))->toBeLessThan(strpos($html, __('ui.quiz_room_members')))
        ->and(substr_count($html, 'wire:key="room-member-'))->toBe(5)
        ->and(substr_count($html, 'sticky bottom-[96px]'))->toBe(2)
        ->and(substr_count($html, 'bg-pagination-surface'))->toBe(2)
        ->and($members)->toHaveCount(12);

    $component->call('gotoPage', 2, 'membersPage')
        ->assertSeeHtml('wire:key="room-member-'.$participantIds['Participant 06'].'"')
        ->assertDontSeeHtml('wire:key="room-member-'.$participantIds['Participant 12'].'"')
        ->assertDontSeeHtml('wire:key="room-member-'.$participantIds['Participant 01'].'"')
        ->call('gotoPage', 3, 'membersPage')
        ->assertSeeHtml('wire:key="room-member-'.$participantIds['Participant 12'].'"')
        ->assertDontSeeHtml('wire:key="room-member-'.$participantIds['Participant 06'].'"')
        ->call('gotoPage', 2, 'leaderboardPage')
        ->assertSee('#6')
        ->assertDontSee('#11');

    expect(substr_count($component->html(), 'wire:key="room-rank-'))->toBe(5);
});

it('labels room pagination progress with participant and ranking items', function () {
    $creator = User::factory()->create();
    $quiz = roomQuiz($creator);
    $room = makeQuizRoom($quiz, $creator, ['leaderboard_visibility' => 'all_joined']);

    foreach (range(1, 7) as $number) {
        $participant = User::factory()->create(['name' => 'Pagination participant '.$number]);
        $room->members()->attach($participant->id, ['joined_at' => now()]);
        QuizAttempt::query()->create([
            'quiz_id' => $quiz->id,
            'quiz_room_id' => $room->id,
            'user_id' => $participant->id,
            'score' => 1,
            'total_questions' => 1,
            'status' => 'completed',
        ]);
    }

    Livewire::actingAs($creator)->test(QuizRoomPage::class, ['uuid' => $room->uuid])
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 5, 'total' => 8, 'items' => __('ui.quiz_pagination_items_participants')]))
        ->assertSee(__('ui.quiz_pagination_progress', ['shown' => 5, 'total' => 7, 'items' => __('ui.quiz_pagination_items_leaderboard')]))
        ->assertDontSee(__('ui.quiz_pagination_progress', ['shown' => 5, 'total' => 8, 'items' => __('ui.quiz_pagination_items_quizzes')]));
});

it('lists unfinished room participants first and labels only completed rows', function () {
    $creator = User::factory()->create();
    $pending = User::factory()->create(['name' => 'A Pending']);
    $completed = User::factory()->create(['name' => 'Z Completed']);
    $quiz = roomQuiz($creator);
    $room = makeQuizRoom($quiz, $creator);
    $room->members()->attach($pending->id, ['joined_at' => now()]);
    $room->members()->attach($completed->id, ['joined_at' => now()]);
    QuizAttempt::query()->create([
        'quiz_id' => $quiz->id,
        'quiz_room_id' => $room->id,
        'user_id' => $completed->id,
        'score' => 1,
        'total_questions' => 1,
        'status' => 'completed',
    ]);

    Livewire::actingAs($pending)->test(QuizRoomPage::class, ['uuid' => $room->uuid])
        ->assertSeeInOrder([
            'wire:key="room-member-'.$pending->id.'"',
            'wire:key="room-member-'.$completed->id.'"',
            'data-room-member-completed="'.$completed->id.'"',
        ])
        ->assertDontSeeHtml('data-room-member-completed="'.$pending->id.'"');
});

it('uses the room owner completion badge as the reset menu trigger', function () {
    $creator = User::factory()->create();
    $quiz = roomQuiz($creator);
    $room = makeQuizRoom($quiz, $creator);
    QuizAttempt::query()->create([
        'quiz_id' => $quiz->id,
        'quiz_room_id' => $room->id,
        'user_id' => $creator->id,
        'score' => 1,
        'total_questions' => 1,
        'status' => 'completed',
    ]);

    $component = Livewire::actingAs($creator)->test(QuizRoomPage::class, ['uuid' => $room->uuid])
        ->assertSeeHtml('data-room-member-completed="'.$creator->id.'"')
        ->assertSeeHtml('x-show="resetOptionsOpen"')
        ->assertDontSeeHtml('aria-label="'.__('ui.more').'"');

    $html = $component->html();
    expect(strpos($html, 'data-room-member-completed="'.$creator->id.'"'))
        ->toBeLessThan(strpos($html, 'x-show="resetOptionsOpen"'));
});

it('shows user avatars in room participant, leaderboard, and result lists', function () {
    $creator = User::factory()->create(['name' => 'Room owner', 'profile_photo_path' => 'profiles/owner.webp']);
    $member = User::factory()->create(['name' => 'Room member', 'profile_photo_path' => 'profiles/member.webp']);
    $quiz = roomQuiz($creator);
    $room = makeQuizRoom($quiz, $creator, ['result_visibility' => 'all_members']);
    $room->members()->attach($member->id, ['joined_at' => now()]);
    $attempt = QuizAttempt::query()->create([
        'quiz_id' => $quiz->id,
        'quiz_room_id' => $room->id,
        'user_id' => $member->id,
        'score' => 1,
        'total_questions' => 1,
        'status' => 'completed',
    ]);
    $memberAvatar = route('profile.photo.show', ['path' => 'profiles/member.webp']);
    $creatorAvatar = route('profile.photo.show', ['path' => 'profiles/owner.webp']);

    $component = Livewire::actingAs($creator)->test(QuizRoomPage::class, ['uuid' => $room->uuid])
        ->assertSee($creatorAvatar)
        ->assertSee($memberAvatar)
        ->assertSee('Room member');
    expect(substr_count($component->html(), $memberAvatar))->toBeGreaterThanOrEqual(3);

    $component->call('showAttemptResult', $attempt->id)->assertSee($memberAvatar);
});

it('lets the room creator edit room settings without changing a quiz they do not own', function () {
    $quizOwner = User::factory()->create();
    $roomCreator = User::factory()->create();
    $quiz = roomQuiz($quizOwner, 'Original quiz');
    $room = makeQuizRoom($quiz, $roomCreator);

    Livewire::actingAs($roomCreator)->test(QuizRooms::class, ['room' => $room->uuid])
        ->set('name', 'Updated room')->set('welcomeMessage', 'New welcome')
        ->set('leaderboardVisibility', 'completed_only')->set('resultVisibility', 'all_members')
        ->call('saveRoom')->assertHasNoErrors();

    expect($room->fresh()->name)->toBe('Updated room')
        ->and($room->fresh()->leaderboard_visibility)->toBe('completed_only')
        ->and($quiz->fresh()->title)->toBe('Original quiz');
});

it('deletes a room and its room attempts so the invitation and scores cannot leak into normal quiz history', function () {
    $creator = User::factory()->create();
    $participant = User::factory()->create();
    $quiz = roomQuiz($creator);
    $room = makeQuizRoom($quiz, $creator);
    $attempt = QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'quiz_room_id' => $room->id, 'user_id' => $participant->id, 'score' => 1, 'total_questions' => 1, 'status' => 'completed']);

    Livewire::actingAs($creator)->test(QuizRooms::class)->call('deleteRoom', $room->id);

    expect(QuizRoom::query()->whereKey($room->id)->exists())->toBeFalse()
        ->and(QuizAttempt::query()->whereKey($attempt->id)->exists())->toBeFalse();
    $this->actingAs($participant)->get(route('quiz.room.show', $room->uuid))->assertNotFound();
});

it('requires a completed participant attempt before allowing notes from other members', function () {
    $creator = User::factory()->create();
    $participant = User::factory()->create();
    $viewer = User::factory()->create();
    $quiz = roomQuiz($creator);
    $room = makeQuizRoom($quiz, $creator, ['result_visibility' => 'completed_only']);
    $room->members()->attach($participant->id, ['joined_at' => now()]);
    $otherAttempt = QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'quiz_room_id' => $room->id, 'user_id' => $participant->id, 'score' => 1, 'total_questions' => 1, 'status' => 'completed']);

    Livewire::actingAs($viewer)->test(QuizRoomPage::class, ['uuid' => $room->uuid])
        ->assertSee(__('ui.quiz_room_leaderboard'))
        ->assertDontSeeHtml('wire:click="showAttemptResult('.$otherAttempt->id.')"')
        ->call('showAttemptResult', $otherAttempt->id)->assertForbidden();

    QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'quiz_room_id' => $room->id, 'user_id' => $viewer->id, 'score' => 0, 'total_questions' => 1, 'status' => 'completed']);
    Livewire::actingAs($viewer)->test(QuizRoomPage::class, ['uuid' => $room->uuid])
        ->assertSeeHtml('wire:click="showAttemptResult('.$otherAttempt->id.')"')
        ->call('showAttemptResult', $otherAttempt->id)->assertSet('selectedAttemptId', $otherAttempt->id);
});

it('ends an in-progress room attempt at the room deadline and exposes its leaderboard only after completion', function () {
    $creator = User::factory()->create();
    $participant = User::factory()->create();
    $viewer = User::factory()->create();
    $runner = User::factory()->create();
    $quiz = roomQuiz($creator);
    $room = makeQuizRoom($quiz, $creator, ['leaderboard_visibility' => 'completed_only']);
    $room->members()->attach($participant->id, ['joined_at' => now()]);
    $room->members()->attach($runner->id, ['joined_at' => now()]);
    QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'quiz_room_id' => $room->id, 'user_id' => $participant->id, 'score' => 1, 'total_questions' => 1, 'status' => 'completed']);

    Livewire::actingAs($viewer)->test(QuizRoomPage::class, ['uuid' => $room->uuid])->assertDontSee(__('ui.quiz_room_leaderboard'));
    QuizAttempt::query()->create(['quiz_id' => $quiz->id, 'quiz_room_id' => $room->id, 'user_id' => $viewer->id, 'score' => 0, 'total_questions' => 1, 'status' => 'completed']);
    Livewire::actingAs($viewer)->test(QuizRoomPage::class, ['uuid' => $room->uuid])->assertSee(__('ui.quiz_room_leaderboard'));

    $component = Livewire::actingAs($runner)->test(QuizLibrary::class)
        ->set('roomToken', $room->uuid)->call('startQuiz', $quiz->id)->call('beginQuiz')
        ->set('selectedAnswer', 'A')->call('submitAnswer');
    $activeAttemptId = $component->get('activeAttemptId');
    $room->update(['ends_at' => now()->addMinute()]);
    $this->travelTo(now()->addMinutes(2));
    $component->call('nextQuestion')->assertSet('quizFinished', true);

    expect(QuizAttempt::query()->whereKey($activeAttemptId)->value('status'))->toBe('completed');
});
