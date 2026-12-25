<?php

use App\Models\User;
use App\Notifications\FinanceActivityNotification;

it('lists only owned notifications with safe metadata and unread pagination', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $user->notify(new FinanceActivityNotification([
        'type' => 'finance_activity',
        'title_key' => 'notification_saved',
        'message_key' => 'notification_recorded',
        'message' => 'Private amount: Rp 999999',
    ]));
    $other->notify(new FinanceActivityNotification(['type' => 'private', 'message' => 'secret']));

    $this->getJson('/api/v1/notifications')->assertUnauthorized();

    $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/notifications?per_page=1');
    $response->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('meta.unread_count', 1)
        ->assertJsonPath('data.0.title_key', 'notification_saved')
        ->assertJsonMissingPath('data.0.message')
        ->assertJsonMissingPath('data.0.message_params');

    $this->getJson('/api/v1/notifications?per_page=101')
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed');
});

it('marks owned ordinary notifications read and refuses to bypass actionable flows', function () {
    $user = User::factory()->create();
    $user->notify(new FinanceActivityNotification(['type' => 'finance_activity']));
    $ordinary = $user->notifications()->where('data->type', 'finance_activity')->firstOrFail();
    $user->notify(new FinanceActivityNotification(['type' => 'chat_connection_request']));
    $actionable = $user->notifications()->where('data->type', 'chat_connection_request')->firstOrFail();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/notifications/'.$ordinary->id.'/read')
        ->assertOk();
    $this->postJson('/api/v1/notifications/'.$actionable->id.'/read')->assertUnprocessable();
    $this->postJson('/api/v1/notifications/read-all')->assertOk();

    expect($ordinary->fresh()->read_at)->not->toBeNull()
        ->and($actionable->fresh()->read_at)->toBeNull();
});

it('does not allow notification lookup across accounts and soft deletes owned items', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $owner->notify(new FinanceActivityNotification(['type' => 'finance_activity']));
    $notification = $owner->notifications()->firstOrFail();

    $this->actingAs($other, 'sanctum')
        ->deleteJson('/api/v1/notifications/'.$notification->id)
        ->assertNotFound();

    $this->actingAs($owner, 'sanctum')
        ->deleteJson('/api/v1/notifications/'.$notification->id)
        ->assertOk();
    expect($owner->notifications()->count())->toBe(0);
});
