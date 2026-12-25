<?php

use App\Models\ChatCall;
use App\Models\ChatCallSignal;
use App\Models\ChatConnection;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function apiCallConnection(User $caller, User $callee, string $status = 'accepted'): ChatConnection
{
    return ChatConnection::query()->create([
        'user_one_id' => min($caller->id, $callee->id),
        'user_two_id' => max($caller->id, $callee->id),
        'requested_by' => $caller->id,
        'status' => $status,
    ]);
}

it('starts, receives, accepts, and ends calls only for connected participants', function () {
    $caller = User::factory()->create(['name' => 'Pemanggil']);
    $callee = User::factory()->create();
    $outsider = User::factory()->create();
    $connection = apiCallConnection($caller, $callee);

    $this->postJson("/api/v1/chat/{$connection->id}/calls")->assertUnauthorized();
    $response = $this->actingAs($caller, 'sanctum')->postJson("/api/v1/chat/{$connection->id}/calls")
        ->assertCreated()->assertJsonPath('status', 'ringing');
    $uuid = $response->json('id');
    $this->postJson("/api/v1/chat/{$connection->id}/calls")->assertConflict();

    $this->actingAs($callee, 'sanctum')->getJson('/api/v1/chat/calls/incoming')
        ->assertOk()->assertJsonPath('call.id', $uuid)->assertJsonPath('call.caller', 'Pemanggil');
    $this->actingAs($outsider, 'sanctum')->postJson("/api/v1/chat/calls/{$uuid}/accept")->assertNotFound();
    $this->actingAs($callee, 'sanctum')->postJson("/api/v1/chat/calls/{$uuid}/accept")
        ->assertOk()->assertJsonPath('status', 'accepted');
    $this->actingAs($caller, 'sanctum')->postJson("/api/v1/chat/calls/{$uuid}/end")
        ->assertOk()->assertJsonPath('status', 'ended');
});

it('exchanges encrypted bounded WebRTC signals only after call acceptance', function () {
    $caller = User::factory()->create();
    $callee = User::factory()->create();
    $outsider = User::factory()->create();
    $connection = apiCallConnection($caller, $callee);
    $call = ChatCall::query()->create([
        'uuid' => (string) Str::uuid(),
        'connection_id' => $connection->id,
        'caller_id' => $caller->id,
        'callee_id' => $callee->id,
        'status' => 'accepted',
        'caller_seen_at' => now(),
        'callee_seen_at' => now(),
    ]);
    $offer = ['type' => 'offer', 'sdp' => 'private-offer-sdp'];

    $this->actingAs($caller, 'sanctum')->postJson("/api/v1/chat/calls/{$call->uuid}/signals", [
        'type' => 'offer', 'payload' => $offer,
    ])->assertCreated();
    $signal = ChatCallSignal::query()->firstOrFail();
    expect(DB::table('chat_call_signals')->where('id', $signal->id)->value('payload'))->not->toContain('private-offer-sdp');

    $this->actingAs($callee, 'sanctum')->getJson("/api/v1/chat/calls/{$call->uuid}/signals?after=0")
        ->assertOk()->assertJsonPath('signals.0.type', 'offer')->assertJsonPath('signals.0.payload.sdp', 'private-offer-sdp');
    $this->actingAs($outsider, 'sanctum')->getJson("/api/v1/chat/calls/{$call->uuid}/signals?after=0")->assertNotFound();
    $this->actingAs($callee, 'sanctum')->postJson("/api/v1/chat/calls/{$call->uuid}/signals", [
        'type' => 'answer', 'payload' => ['type' => 'answer', 'sdp' => 'answer-sdp'],
    ])->assertCreated();
    $this->postJson("/api/v1/chat/calls/{$call->uuid}/signals", [
        'type' => 'candidate', 'payload' => ['candidate' => str_repeat('x', 8193)],
    ])->assertUnprocessable();
});

it('rejects calls on pending connections and allows only the callee to reject', function () {
    $caller = User::factory()->create();
    $callee = User::factory()->create();
    $connection = apiCallConnection($caller, $callee, 'pending');
    $this->actingAs($caller, 'sanctum')->postJson("/api/v1/chat/{$connection->id}/calls")->assertNotFound();

    $connection->update(['status' => 'accepted']);
    $callResponse = $this->postJson("/api/v1/chat/{$connection->id}/calls")->assertCreated();
    $uuid = $callResponse->json('id');
    $this->postJson("/api/v1/chat/calls/{$uuid}/reject")->assertForbidden();
    $this->actingAs($callee, 'sanctum')->postJson("/api/v1/chat/calls/{$uuid}/reject")
        ->assertOk()->assertJsonPath('status', 'rejected');
});
