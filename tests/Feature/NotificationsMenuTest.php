<?php

use App\Livewire\NotificationsMenu;
use App\Models\ChatConnection;
use App\Models\DatabaseNotification;
use App\Models\Quiz;
use App\Models\QuizTeam;
use App\Models\User;
use App\Notifications\ChatActivityNotification;
use App\Notifications\ChatMentionNotification;
use App\Notifications\FinanceActivityNotification;
use App\Notifications\QuizTeamNotification;
use App\Notifications\ReleaseLogNotification;
use App\Support\ReleaseLogRepository;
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
        ->assertSee('wire:click="toggleOpen"', false)
        ->assertSee('x-on:click.outside="$wire.open = false"', false)
        ->assertSee('x-show="$wire.open"', false)
        ->assertSee('wire:ignore data-notification-toast', false)
        ->assertSee('data-notification-toast-card', false)
        ->assertSee('data-notification-toast-check', false)
        ->assertDontSee('toastType', false)
        ->assertDontSee('toastVisible', false)
        ->assertSee(asset('app/sound/notifications/notification.mp3'), false);
});

it('plays the local sound when a new notification arrives during polling', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $menu = Livewire::test(NotificationsMenu::class);
    $user->notify(new FinanceActivityNotification(['title_key' => 'notification_saved', 'message' => 'Baru masuk']));
    $user->notify(new FinanceActivityNotification(['title_key' => 'notification_saved', 'message' => 'Juga masuk']));

    $menu->call('pollNotifications')->assertDispatched('notification-arrived');
    $event = collect($menu->effects['dispatches'])->firstWhere('name', 'notification-arrived');
    $titles = array_column($event['params']['notifications'], 'title');

    expect($titles)->toHaveCount(3)
        ->toContain(__('ui.notification_saved'))
        ->toContain(__('ui.app_release_notification_title'));
});

it('announces the latest release to a user and rings once in their login session', function () {
    $user = User::factory()->create();
    $latestVersion = app(ReleaseLogRepository::class)->all()[0]['version'];
    $this->actingAs($user);

    $menu = Livewire::test(NotificationsMenu::class);
    $releaseNotification = $user->notifications()->where('data->type', 'app_release')->firstOrFail();

    $menu->assertSee(__('ui.app_release_notification_title'))
        ->assertSee(__('ui.app_release_notification_message', ['version' => $latestVersion]))
        ->assertSee('app-release-action', false)
        ->assertSee('grid-cols-[minmax(0,1fr)_auto]', false)
        ->assertSee('col-span-2', false)
        ->call('pollNotifications')->assertDispatched('notification-arrived');
    expect($releaseNotification->data['release_version'])->toBe($latestVersion)
        ->and($user->notifications()->where('data->type', 'app_release')->count())->toBe(1);

    Livewire::test(NotificationsMenu::class)
        ->call('pollNotifications')
        ->assertNotDispatched('notification-arrived');
});

it('shows only the latest release notification and excludes older releases from its unread count', function () {
    $user = User::factory()->create();
    $releases = app(ReleaseLogRepository::class)->all();
    $latestVersion = $releases[0]['version'];
    $olderVersion = $releases[1]['version'];
    $user->notify(new ReleaseLogNotification($olderVersion));
    $oldNotification = $user->notifications()->firstOrFail();
    $oldNotification->forceFill(['created_at' => now()->subHour()])->save();
    $this->actingAs($user);

    $menu = Livewire::test(NotificationsMenu::class)
        ->assertSee(__('ui.app_release_notification_message', ['version' => $latestVersion]))
        ->assertDontSee(__('ui.app_release_notification_message', ['version' => $olderVersion]))
        ->assertSee('>1</span>', false);

    $menu->call('pollNotifications')->assertDispatched('notification-arrived');
    $event = collect($menu->effects['dispatches'])->firstWhere('name', 'notification-arrived');
    expect(array_column($event['params']['notifications'], 'title'))
        ->toBe([__('ui.app_release_notification_title')])
        ->and($user->notifications()->where('data->type', 'app_release')->count())->toBe(2);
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

    $notification = $user->notifications()->where('type', FinanceActivityNotification::class)->firstOrFail();
    $createdAt = now('UTC')->subDay()->setTime(5, 7);
    $notification->forceFill(['created_at' => $createdAt])->save();

    Livewire::test(NotificationsMenu::class)
        ->assertSee('title="'.$createdAt->copy()->timezone('Asia/Jakarta')->translatedFormat('j M Y, H:i').'"', false)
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

it('shows chat connection and group activity in the global notifications menu', function () {
    $user = User::factory()->create();
    $user->notify(new ChatActivityNotification('group_added', ['actor' => 'Mira', 'group' => 'Keluarga']));
    $this->actingAs($user);

    Livewire::test(NotificationsMenu::class)
        ->assertSee(__('ui.chat_group_added_title'))
        ->assertSee(__('ui.chat_group_added_message', ['actor' => 'Mira', 'group' => 'Keluarga']));
});

it('accepts a connection request from the global notification', function () {
    $requester = User::factory()->create(['name' => 'Peminta']);
    $recipient = User::factory()->create(['name' => 'Penerima']);
    $connection = ChatConnection::query()->create([
        'user_one_id' => min($requester->id, $recipient->id),
        'user_two_id' => max($requester->id, $recipient->id),
        'requested_by' => $requester->id,
        'status' => 'pending',
    ]);
    $notification = $recipient->notifications()->create([
        'id' => (string) str()->uuid(),
        'type' => ChatActivityNotification::class,
        'data' => [
            'type' => 'chat_connection_request',
            'connection_id' => $connection->id,
            'title_key' => 'chat_connection_request_title',
            'message_key' => 'chat_connection_request_message',
            'message_params' => ['sender' => $requester->name],
            'sender_id' => $requester->id,
        ],
    ]);

    Livewire::actingAs($recipient)->test(NotificationsMenu::class)
        ->assertSee(__('ui.quiz_team_accept'))
        ->assertSee(__('ui.quiz_team_decline'))
        ->call('respondToChatConnection', $notification->id, true)
        ->assertHasNoErrors();

    expect($connection->fresh()->status)->toBe('accepted')
        ->and($notification->fresh()->read_at)->not->toBeNull()
        ->and($requester->notifications()->where('data->title_key', 'chat_connection_accepted_title')->exists())->toBeTrue();
});

it('adds accept and decline actions to an existing connection request notification', function () {
    $requester = User::factory()->create(['name' => 'Test User']);
    $recipient = User::factory()->create();
    $connection = ChatConnection::query()->create([
        'user_one_id' => min($requester->id, $recipient->id),
        'user_two_id' => max($requester->id, $recipient->id),
        'requested_by' => $requester->id,
        'status' => 'pending',
    ]);
    $notification = $recipient->notifications()->create([
        'id' => (string) str()->uuid(),
        'type' => ChatActivityNotification::class,
        'data' => [
            'type' => 'chat_activity',
            'title_key' => 'chat_connection_request_title',
            'message_key' => 'chat_connection_request_message',
            'message_params' => ['sender' => $requester->name],
        ],
    ]);

    Livewire::actingAs($recipient)->test(NotificationsMenu::class)
        ->assertSee(__('ui.quiz_team_accept'))
        ->assertSee(__('ui.quiz_team_decline'))
        ->call('respondToChatConnection', $notification->id, true)
        ->assertHasNoErrors();

    expect($connection->fresh()->status)->toBe('accepted')
        ->and($notification->fresh()->read_at)->not->toBeNull()
        ->and($notification->fresh()->data['connection_id'])->toBe($connection->id);
});

it('declines a connection request from the global notification', function () {
    $requester = User::factory()->create();
    $recipient = User::factory()->create();
    $connection = ChatConnection::query()->create([
        'user_one_id' => min($requester->id, $recipient->id),
        'user_two_id' => max($requester->id, $recipient->id),
        'requested_by' => $requester->id,
        'status' => 'pending',
    ]);
    $notification = $recipient->notifications()->create([
        'id' => (string) str()->uuid(),
        'type' => ChatActivityNotification::class,
        'data' => [
            'type' => 'chat_connection_request',
            'connection_id' => $connection->id,
            'title_key' => 'chat_connection_request_title',
            'message_key' => 'chat_connection_request_message',
            'message_params' => ['sender' => $requester->name],
            'sender_id' => $requester->id,
        ],
    ]);

    Livewire::actingAs($recipient)->test(NotificationsMenu::class)
        ->call('respondToChatConnection', $notification->id, false)
        ->assertHasNoErrors();

    expect($connection->fresh())->toBeNull()
        ->and($notification->fresh()->read_at)->not->toBeNull();
});

it('does not let the requester accept their own connection notification', function () {
    $requester = User::factory()->create();
    $recipient = User::factory()->create();
    $connection = ChatConnection::query()->create([
        'user_one_id' => min($requester->id, $recipient->id),
        'user_two_id' => max($requester->id, $recipient->id),
        'requested_by' => $requester->id,
        'status' => 'pending',
    ]);
    $notification = $requester->notifications()->create([
        'id' => (string) str()->uuid(),
        'type' => ChatActivityNotification::class,
        'data' => [
            'type' => 'chat_connection_request',
            'connection_id' => $connection->id,
            'sender_id' => $requester->id,
            'title_key' => 'chat_connection_request_title',
            'message_key' => 'chat_connection_request_message',
            'message_params' => ['sender' => $requester->name],
        ],
    ]);

    Livewire::actingAs($requester)->test(NotificationsMenu::class)
        ->call('respondToChatConnection', $notification->id, true)
        ->assertForbidden();

    expect($connection->fresh()->status)->toBe('pending');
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
        ->assertRedirect(route('quiz.teams.for', $quiz->id));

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
        ->and(DatabaseNotification::onlyTrashed()->where('notifiable_id', $user->id)->count())->toBe(3);
});
