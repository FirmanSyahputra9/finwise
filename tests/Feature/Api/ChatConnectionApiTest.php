<?php

use App\Models\ChatConnection;
use App\Models\ChatContactNickname;
use App\Models\User;
use App\Notifications\ChatActivityNotification;

it('lists only connections involving the token owner with incoming and outgoing direction', function () {
    $owner = User::factory()->create();
    $incoming = User::factory()->create();
    $outgoing = User::factory()->create();
    ChatConnection::query()->create([
        'user_one_id' => min($owner->id, $incoming->id),
        'user_two_id' => max($owner->id, $incoming->id),
        'requested_by' => $incoming->id,
        'status' => 'pending',
    ]);
    ChatConnection::query()->create([
        'user_one_id' => min($owner->id, $outgoing->id),
        'user_two_id' => max($owner->id, $outgoing->id),
        'requested_by' => $owner->id,
        'status' => 'pending',
    ]);

    $this->getJson('/api/v1/chat/connections')->assertUnauthorized();
    $response = $this->actingAs($owner, 'sanctum')->getJson('/api/v1/chat/connections?status=pending');
    $response->assertOk()->assertJsonCount(2, 'data');
    expect(collect($response->json('data'))->pluck('direction')->sort()->values()->all())->toBe(['incoming', 'outgoing']);
});

it('creates a pending request by profile id, notifies the target, and avoids duplicate requests', function () {
    $sender = User::factory()->create(['name' => 'Pengirim']);
    $target = User::factory()->create(['name' => 'Penerima']);

    $this->actingAs($sender, 'sanctum')
        ->postJson('/api/v1/chat/connections', ['profile_id' => $target->profileId()])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.direction', 'outgoing');
    $this->postJson('/api/v1/chat/connections', ['profile_id' => $target->profileId()])->assertOk();

    expect(ChatConnection::query()->count())->toBe(1)
        ->and($target->notifications()->where('data->type', 'chat_connection_request')->count())->toBe(1);

    $this->postJson('/api/v1/chat/connections', ['profile_id' => $sender->profileId()])->assertNotFound();
    $this->postJson('/api/v1/chat/connections', ['profile_id' => 'not-an-account'])->assertUnprocessable();
});

it('accepts or declines only an incoming pending request and synchronizes notifications', function () {
    $sender = User::factory()->create(['name' => 'Pengirim']);
    $receiver = User::factory()->create(['name' => 'Penerima']);
    $this->actingAs($sender, 'sanctum')
        ->postJson('/api/v1/chat/connections', ['profile_id' => $receiver->profileId()])
        ->assertCreated();
    $connection = ChatConnection::query()->firstOrFail();
    $notification = $receiver->notifications()->where('data->type', 'chat_connection_request')->firstOrFail();

    $this->actingAs($sender, 'sanctum')
        ->postJson('/api/v1/chat/connections/'.$connection->id.'/respond', ['accept' => true])
        ->assertForbidden();
    $this->actingAs($receiver, 'sanctum')
        ->postJson('/api/v1/chat/connections/'.$connection->id.'/respond', ['accept' => true])
        ->assertOk()
        ->assertJsonPath('data.status', 'accepted');
    expect($connection->fresh()->status)->toBe('accepted')
        ->and($notification->fresh()->read_at)->not->toBeNull()
        ->and($sender->notifications()->where('data->type', 'chat_activity')->exists())->toBeTrue();

    $another = User::factory()->create();
    $decliner = User::factory()->create();
    $decliner->notify(new ChatActivityNotification('connection_request', [
        'sender' => $another->name,
        'connection_id' => 999,
        'sender_id' => $another->id,
    ]));
    $pending = ChatConnection::query()->create([
        'user_one_id' => min($another->id, $decliner->id),
        'user_two_id' => max($another->id, $decliner->id),
        'requested_by' => $another->id,
        'status' => 'pending',
    ]);

    $this->actingAs($decliner, 'sanctum')
        ->postJson('/api/v1/chat/connections/'.$pending->id.'/respond', ['accept' => false])
        ->assertOk()
        ->assertJsonPath('data.status', 'declined');
    expect(ChatConnection::query()->whereKey($pending->id)->exists())->toBeFalse();
});

it('stores a private nickname only for accepted contacts and exposes it only to its owner', function () {
    $owner = User::factory()->create(['name' => 'Pemilik']);
    $contact = User::factory()->create(['name' => 'Nama Akun']);
    $outsider = User::factory()->create();
    $connection = ChatConnection::query()->create([
        'user_one_id' => min($owner->id, $contact->id),
        'user_two_id' => max($owner->id, $contact->id),
        'requested_by' => $owner->id,
        'status' => 'accepted',
    ]);

    $this->actingAs($owner, 'sanctum')
        ->patchJson('/api/v1/chat/connections/'.$connection->id.'/nickname', ['nickname' => '  Sahabat  '])
        ->assertOk()->assertJsonPath('data.nickname', 'Sahabat');
    $this->getJson('/api/v1/chat/connections?status=accepted')
        ->assertOk()->assertJsonPath('data.0.user.name', 'Nama Akun')
        ->assertJsonPath('data.0.user.nickname', 'Sahabat');
    $this->actingAs($contact, 'sanctum')->getJson('/api/v1/chat/connections?status=accepted')
        ->assertOk()->assertJsonPath('data.0.user.nickname', null);
    $this->actingAs($outsider, 'sanctum')
        ->patchJson('/api/v1/chat/connections/'.$connection->id.'/nickname', ['nickname' => 'Tidak sah'])
        ->assertNotFound();
    $this->actingAs($owner, 'sanctum')
        ->patchJson('/api/v1/chat/connections/'.$connection->id.'/nickname', ['nickname' => str_repeat('a', 51)])
        ->assertUnprocessable();
    $this->deleteJson('/api/v1/chat/connections/'.$connection->id.'/nickname')->assertNoContent();

    expect(ChatContactNickname::query()->exists())->toBeFalse();
});
