<?php

use App\Models\ChatConnection;
use App\Models\ChatGroup;
use App\Models\User;

it('creates a group with the creator as admin and invites only accepted contacts', function () {
    $creator = User::factory()->create(['name' => 'Admin']);
    $member = User::factory()->create(['name' => 'Anggota']);
    $stranger = User::factory()->create();
    ChatConnection::query()->create([
        'user_one_id' => min($creator->id, $member->id),
        'user_two_id' => max($creator->id, $member->id),
        'requested_by' => $creator->id,
        'status' => 'accepted',
    ]);

    $this->postJson('/api/v1/chat/groups', ['name' => 'Grup A', 'invite_user_ids' => [$member->id]])
        ->assertUnauthorized();
    $this->actingAs($creator, 'sanctum')
        ->postJson('/api/v1/chat/groups', ['name' => '  Grup A  ', 'invite_user_ids' => [$member->id]])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Grup A')
        ->assertJsonPath('data.role', 'admin');

    $group = ChatGroup::query()->firstOrFail();
    expect($group->members()->whereKey($creator->id)->firstOrFail()->pivot->role)->toBe('admin')
        ->and($group->members()->whereKey($member->id)->firstOrFail()->pivot->role)->toBe('member')
        ->and($member->notifications()->where('data->message_key', 'chat_group_added_message')->exists())->toBeTrue();

    $this->postJson('/api/v1/chat/groups', ['name' => 'Bukan kontak', 'invite_user_ids' => [$stranger->id]])
        ->assertForbidden();
    $this->postJson('/api/v1/chat/groups', ['name' => 'Kebanyakan', 'invite_user_ids' => range(1, 31)])
        ->assertUnprocessable();
});

it('lists only groups where the token owner is a member', function () {
    $member = User::factory()->create();
    $outsider = User::factory()->create();
    $visible = ChatGroup::query()->create(['name' => 'Terlihat', 'creator_id' => $member->id]);
    $visible->members()->attach([$member->id => ['role' => 'admin']]);
    $hidden = ChatGroup::query()->create(['name' => 'Rahasia', 'creator_id' => $outsider->id]);
    $hidden->members()->attach([$outsider->id => ['role' => 'admin']]);

    $response = $this->actingAs($member, 'sanctum')->getJson('/api/v1/chat/groups');
    $response->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $visible->id)
        ->assertJsonPath('data.0.members.0.role', 'admin')
        ->assertJsonMissing(['name' => 'Rahasia']);
});

it('limits member management to admins, notifies invite/remove, protects the last admin, and deletes group history', function () {
    $admin = User::factory()->create(['name' => 'Admin']);
    $member = User::factory()->create(['name' => 'Anggota']);
    $invitee = User::factory()->create(['name' => 'Undangan']);
    ChatConnection::query()->create([
        'user_one_id' => min($admin->id, $invitee->id),
        'user_two_id' => max($admin->id, $invitee->id),
        'requested_by' => $admin->id,
        'status' => 'accepted',
    ]);
    $group = ChatGroup::query()->create(['name' => 'Teman', 'creator_id' => $admin->id]);
    $group->members()->attach([
        $admin->id => ['role' => 'admin'],
        $member->id => ['role' => 'member'],
    ]);

    $this->actingAs($member, 'sanctum')
        ->postJson('/api/v1/chat/groups/'.$group->id.'/members', ['user_id' => $invitee->id])
        ->assertForbidden();
    $this->actingAs($admin, 'sanctum')
        ->postJson('/api/v1/chat/groups/'.$group->id.'/members', ['user_id' => $invitee->id])
        ->assertCreated();
    expect($invitee->notifications()->where('data->message_key', 'chat_group_added_message')->exists())->toBeTrue();

    $this->deleteJson('/api/v1/chat/groups/'.$group->id.'/members/'.$admin->id)->assertUnprocessable();
    $this->deleteJson('/api/v1/chat/groups/'.$group->id.'/members/'.$member->id)->assertOk();
    expect($group->members()->whereKey($member->id)->exists())->toBeFalse()
        ->and($member->notifications()->where('data->message_key', 'chat_group_removed_message')->exists())->toBeTrue();

    $this->actingAs($member, 'sanctum')->deleteJson('/api/v1/chat/groups/'.$group->id)->assertNotFound();
    $this->actingAs($admin, 'sanctum')->deleteJson('/api/v1/chat/groups/'.$group->id)->assertOk();
    expect(ChatGroup::query()->whereKey($group->id)->exists())->toBeFalse();
});
