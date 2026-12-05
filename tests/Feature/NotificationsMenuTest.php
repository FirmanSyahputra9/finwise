<?php

use App\Livewire\NotificationsMenu;
use App\Models\ChatConnection;
use App\Models\DatabaseNotification;
use App\Models\Quiz;
use App\Models\QuizTeam;
use App\Models\User;
use App\Notifications\ChatMentionNotification;
use App\Notifications\FinanceActivityNotification;
use App\Notifications\QuizTeamNotification;
use Livewire\Livewire;

it('offers a phone notification permission control', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(NotificationsMenu::class)
        ->assertSee('data-enable-notifications', false)
        ->assertSee(__('ui.enable_notifications'));
});

it('refreshes notification updates on a regular polling interval', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(NotificationsMenu::class)
        ->assertSee('wire:poll.5s="pollNotifications"', false)
        ->assertSee(asset('app/sound/notifications/notification.mp3'), false);
});

it('plays the local sound when a new notification arrives during polling', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $menu = Livewire::test(NotificationsMenu::class);
    $user->notify(new FinanceActivityNotification(['title_key' => 'notification_saved', 'message' => 'Baru masuk']));

    $menu->call('pollNotifications')->assertDispatched('notification-arrived');
});

it('loads the latest notifications when the global menu is opened', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $menu = Livewire::test(NotificationsMenu::class);
    $user->notify(new FinanceActivityNotification(['title_key' => 'notification_saved', 'message' => 'Baru masuk']));

    $menu->call('toggleOpen')
        ->assertSet('open', true)
        ->assertSee(__('ui.notification_saved'));
});

it('formats notification time in the application timezone before rendering', function () {
    $user = User::factory()->create();
    $user->notify(new FinanceActivityNotification(['title' => 'Satu']));
    $this->actingAs($user);
    config(['app.display_timezone' => 'Asia/Jakarta']);

    $notification = $user->notifications()->first();
    $notification->forceFill(['created_at' => now('UTC')->setTime(5, 7)])->save();

    Livewire::test(NotificationsMenu::class)
        ->assertSee('12:07')
        ->assertSee('datetime="'.$notification->created_at->toIso8601String().'"', false);
});

it('shows chat mentions in the global notifications menu', function () {
    $user = User::factory()->create();
    $user->notify(new ChatMentionNotification(['sender' => 'Mira', 'conversation' => 'Keluarga']));
    $this->actingAs($user);

    Livewire::test(NotificationsMenu::class)
        ->assertSee(__('ui.chat_mention_title'))
        ->assertSee(__('ui.chat_mention_message', ['sender' => 'Mira', 'conversation' => 'Keluarga']));
});

it('shows team quiz invitations in the global notifications menu', function () {
    $user = User::factory()->create();
    $user->notify(new QuizTeamNotification('invited', ['team' => 'Bintang', 'actor' => 'Mira']));
    $this->actingAs($user);

    Livewire::test(NotificationsMenu::class)
        ->assertSee(__('ui.quiz_team_notification_invited_title'))
        ->assertSee(__('ui.quiz_team_notification_invited_message', ['team' => 'Bintang', 'actor' => 'Mira']))
        ->assertSee(__('ui.quiz_team_accept'))
        ->assertSee(__('ui.quiz_team_decline'));
});

it('accepts a team invitation directly from the global notification', function () {
    $leader = User::factory()->create();
    $invitee = User::factory()->create();
    $quiz = Quiz::query()->create(['user_id' => $leader->id, 'title' => 'Kuis', 'questions' => [['prompt' => 'Q', 'choices' => ['A' => 'A'], 'answer' => 'A']]]);
    ChatConnection::query()->create([
        'user_one_id' => min($leader->id, $invitee->id), 'user_two_id' => max($leader->id, $invitee->id),
        'requested_by' => $leader->id, 'status' => 'accepted',
    ]);
    $team = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Bintang',
        'member_ids' => [$leader->id], 'members' => [['id' => $leader->id, 'name' => $leader->name]], 'invitee_ids' => [$invitee->id],
    ]);
    $invitee->notify(new QuizTeamNotification('invited', ['team' => $team->name, 'actor' => $leader->name, 'team_id' => $team->id]));
    $notification = $invitee->notifications()->firstOrFail();

    Livewire::actingAs($invitee)->test(NotificationsMenu::class)
        ->call('acceptTeamInvitation', $notification->id)
        ->assertHasNoErrors()
        ->assertDontSee(__('ui.quiz_team_accept'));

    expect($team->fresh()->member_ids)->toContain($invitee->id)
        ->and($leader->notifications()->where('data->title_key', 'quiz_team_notification_accepted_title')->exists())->toBeTrue();
});

it('declines a team invitation directly from the global notification', function () {
    $leader = User::factory()->create();
    $invitee = User::factory()->create();
    $quiz = Quiz::query()->create(['user_id' => $leader->id, 'title' => 'Kuis', 'questions' => [['prompt' => 'Q', 'choices' => ['A' => 'A'], 'answer' => 'A']]]);
    $team = QuizTeam::query()->create([
        'quiz_id' => $quiz->id, 'leader_id' => $leader->id, 'name' => 'Bintang',
        'member_ids' => [$leader->id], 'members' => [['id' => $leader->id, 'name' => $leader->name]], 'invitee_ids' => [$invitee->id],
    ]);
    $invitee->notify(new QuizTeamNotification('invited', ['team' => $team->name, 'actor' => $leader->name, 'team_id' => $team->id]));
    $notification = $invitee->notifications()->firstOrFail();

    Livewire::actingAs($invitee)->test(NotificationsMenu::class)
        ->call('declineTeamInvitation', $notification->id)
        ->assertHasNoErrors()
        ->assertDontSee(__('ui.quiz_team_accept'));

    expect($team->fresh()->invitee_ids)->toBe([]);
});

it('moves all of the current user notifications to soft delete', function () {
    $user = User::factory()->create();
    $user->notify(new FinanceActivityNotification(['title' => 'Satu']));
    $user->notify(new FinanceActivityNotification(['title' => 'Dua']));
    $this->actingAs($user);

    Livewire::test(NotificationsMenu::class)
        ->call('deleteAll')
        ->assertHasNoErrors();

    expect($user->notifications()->count())->toBe(0)
        ->and(DatabaseNotification::onlyTrashed()->where('notifiable_id', $user->id)->count())->toBe(2);
});
