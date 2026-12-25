<?php

use App\Models\ChatConnection;
use App\Models\ChatGroup;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

it('sends encrypted direct text and paginates messages only for accepted participants', function () {
    $sender = User::factory()->create(['name' => 'Pengirim']);
    $recipient = User::factory()->create(['name' => 'Penerima']);
    $outsider = User::factory()->create();
    $connection = ChatConnection::query()->create([
        'user_one_id' => min($sender->id, $recipient->id),
        'user_two_id' => max($sender->id, $recipient->id),
        'requested_by' => $sender->id,
        'status' => 'accepted',
    ]);

    $this->postJson('/api/v1/chat/direct/'.$connection->id.'/messages', ['message' => 'Hello'])->assertUnauthorized();
    $this->actingAs($sender, 'sanctum')
        ->postJson('/api/v1/chat/direct/'.$connection->id.'/messages', ['message' => '  Hello @Penerima  '])
        ->assertCreated()
        ->assertJsonPath('data.body', 'Hello @Penerima')
        ->assertJsonPath('data.kind', 'text');
    $message = ChatMessage::query()->firstOrFail();
    expect($message->body)->toBe('Hello @Penerima')
        ->and(DB::table('chat_messages')->where('id', $message->id)->value('body'))->not->toBe('Hello @Penerima')
        ->and($recipient->notifications()->where('data->message_key', 'chat_mention_message')->exists())->toBeTrue();

    $this->actingAs($outsider, 'sanctum')
        ->getJson('/api/v1/chat/direct/'.$connection->id.'/messages')
        ->assertNotFound();
    $this->actingAs($recipient, 'sanctum')
        ->getJson('/api/v1/chat/direct/'.$connection->id.'/messages?per_page=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.body', 'Hello @Penerima');
});

it('reads and writes group text only for members and purges expired messages', function () {
    $owner = User::factory()->create(['name' => 'Admin']);
    $member = User::factory()->create(['name' => 'Anggota']);
    $outsider = User::factory()->create();
    $group = ChatGroup::query()->create(['name' => 'Obrolan', 'creator_id' => $owner->id, 'retention_days' => 1]);
    $group->members()->attach([$owner->id => ['role' => 'admin'], $member->id => ['role' => 'member']]);
    $expired = ChatMessage::query()->create(['group_id' => $group->id, 'sender_id' => $owner->id, 'body' => 'Lewat']);
    $expired->forceFill(['created_at' => now()->subDays(2)])->save();

    $this->actingAs($outsider, 'sanctum')
        ->postJson('/api/v1/chat/group/'.$group->id.'/messages', ['message' => 'Bukan anggota'])
        ->assertNotFound();
    $this->actingAs($member, 'sanctum')
        ->postJson('/api/v1/chat/group/'.$group->id.'/messages', ['message' => 'Pesan grup'])
        ->assertCreated();
    $response = $this->getJson('/api/v1/chat/group/'.$group->id.'/messages');

    $response->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.body', 'Pesan grup');
    expect(ChatMessage::query()->whereKey($expired->id)->exists())->toBeFalse();
    $this->postJson('/api/v1/chat/group/'.$group->id.'/messages', ['message' => str_repeat('a', 2001)])
        ->assertUnprocessable();
});

it('returns older messages using the cursor and rejects empty text', function () {
    $owner = User::factory()->create();
    $contact = User::factory()->create();
    $connection = ChatConnection::query()->create([
        'user_one_id' => min($owner->id, $contact->id),
        'user_two_id' => max($owner->id, $contact->id),
        'requested_by' => $owner->id,
        'status' => 'accepted',
    ]);
    foreach (['One', 'Two', 'Three'] as $body) {
        ChatMessage::query()->create(['connection_id' => $connection->id, 'sender_id' => $owner->id, 'body' => $body]);
    }

    $response = $this->actingAs($owner, 'sanctum')->getJson('/api/v1/chat/direct/'.$connection->id.'/messages?per_page=2');
    $response->assertOk()->assertJsonPath('data.0.body', 'Two')->assertJsonPath('data.1.body', 'Three');
    $before = $response->json('meta.next_cursor');
    $this->getJson('/api/v1/chat/direct/'.$connection->id.'/messages?before='.$before)
        ->assertOk()->assertJsonPath('data.0.body', 'One');
    $this->postJson('/api/v1/chat/direct/'.$connection->id.'/messages', ['message' => '   '])->assertUnprocessable();
});

it('advances read position only to incoming messages included in the visible ID batch', function () {
    $reader = User::factory()->create();
    $sender = User::factory()->create();
    $connection = ChatConnection::query()->create([
        'user_one_id' => min($reader->id, $sender->id),
        'user_two_id' => max($reader->id, $sender->id),
        'requested_by' => $sender->id,
        'status' => 'accepted',
    ]);
    $incomingOne = ChatMessage::query()->create(['connection_id' => $connection->id, 'sender_id' => $sender->id, 'body' => 'Masuk 1']);
    $own = ChatMessage::query()->create(['connection_id' => $connection->id, 'sender_id' => $reader->id, 'body' => 'Keluar']);
    $incomingTwo = ChatMessage::query()->create(['connection_id' => $connection->id, 'sender_id' => $sender->id, 'body' => 'Masuk 2']);

    $this->getJson('/api/v1/chat/direct/'.$connection->id.'/read-position')->assertUnauthorized();
    $this->actingAs($reader, 'sanctum')
        ->postJson('/api/v1/chat/direct/'.$connection->id.'/read-position', ['message_ids' => [$incomingOne->id, $own->id, $incomingTwo->id]])
        ->assertOk()
        ->assertJsonPath('data.last_read_message_id', $incomingTwo->id);
    $this->postJson('/api/v1/chat/direct/'.$connection->id.'/read-position', ['message_ids' => [$own->id]])
        ->assertOk()
        ->assertJsonPath('data.last_read_message_id', $incomingTwo->id);
    $this->postJson('/api/v1/chat/direct/'.$connection->id.'/read-position', ['message_ids' => range(1, 101)])
        ->assertUnprocessable();
});

it('lets direct participants and group admins change retention within the supported choices', function () {
    $admin = User::factory()->create();
    $member = User::factory()->create();
    $contact = User::factory()->create();
    $connection = ChatConnection::query()->create([
        'user_one_id' => min($admin->id, $contact->id),
        'user_two_id' => max($admin->id, $contact->id),
        'requested_by' => $admin->id,
        'status' => 'accepted',
    ]);
    $group = ChatGroup::query()->create(['name' => 'Retensi', 'creator_id' => $admin->id]);
    $group->members()->attach([$admin->id => ['role' => 'admin'], $member->id => ['role' => 'member']]);

    $this->actingAs($admin, 'sanctum')
        ->patchJson('/api/v1/chat/direct/'.$connection->id.'/retention', ['days' => 7])
        ->assertOk()
        ->assertJsonPath('data.retention_days', 7);
    $this->patchJson('/api/v1/chat/group/'.$group->id.'/retention', ['days' => 3])->assertOk();
    $this->actingAs($member, 'sanctum')
        ->patchJson('/api/v1/chat/group/'.$group->id.'/retention', ['days' => 5])
        ->assertForbidden();
    $this->patchJson('/api/v1/chat/direct/'.$connection->id.'/retention', ['days' => 2])->assertUnprocessable();

    expect($connection->fresh()->retention_days)->toBe(7)
        ->and($group->fresh()->retention_days)->toBe(3);
});

it('uploads private WebP chat photos through the API and serves them only to conversation members', function () {
    Storage::fake('local');
    $sender = User::factory()->create(['name' => 'Pengirim']);
    $receiver = User::factory()->create();
    $outsider = User::factory()->create();
    $connection = ChatConnection::query()->create([
        'user_one_id' => min($sender->id, $receiver->id),
        'user_two_id' => max($sender->id, $receiver->id),
        'requested_by' => $sender->id,
        'status' => 'accepted',
    ]);
    $webp = base64_decode('UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEAAUAmJaQAA3AA/v89WAAAAA==', true);

    $this->actingAs($sender, 'sanctum')->post('/api/v1/chat/direct/'.$connection->id.'/messages/photos', [
        'message' => 'Lihat ini',
        'photos' => [UploadedFile::fake()->createWithContent('receipt.webp', $webp)],
    ], ['Accept' => 'application/json'])->assertCreated()
        ->assertJsonPath('data.kind', 'image')
        ->assertJsonPath('data.body', 'Lihat ini')
        ->assertJsonCount(1, 'data.attachments');

    $message = ChatMessage::query()->firstOrFail();
    $attachment = $message->imageAttachment();
    expect($attachment)->not->toBeNull()
        ->and(DB::table('chat_messages')->where('id', $message->id)->value('body'))->not->toContain($attachment['path']);
    Storage::disk('local')->assertExists($attachment['path']);
    $url = parse_url($this->getJson('/api/v1/chat/direct/'.$connection->id.'/messages')->json('data.0.attachments.0.url'), PHP_URL_PATH);
    $attachmentResponse = $this->actingAs($receiver, 'sanctum')->get($url)->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($attachmentResponse->headers->get('Cache-Control'))->toContain('private')->toContain('no-store');
    $this->actingAs($outsider, 'sanctum')->get($url)->assertNotFound();

    $this->actingAs($sender, 'sanctum')->post('/api/v1/chat/direct/'.$connection->id.'/messages/photos', [
        'photos' => [UploadedFile::fake()->createWithContent('not-webp.png', 'not an image')],
    ], ['Accept' => 'application/json'])->assertUnprocessable();
});
