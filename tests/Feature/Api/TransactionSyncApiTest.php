<?php

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\FinanceActivityNotification;
use Illuminate\Support\Facades\Notification;

it('syncs transactions idempotently without accepting owner_id from the client', function () {
    Notification::fake();
    $user = User::factory()->create();
    $account = Account::query()->create(['user_id' => $user->id, 'name' => 'Cash', 'type' => 'cash']);
    $category = Category::query()->create(['user_id' => $user->id, 'name' => 'Food', 'type' => 'expense']);
    $token = $user->createToken('offline sync')->plainTextToken;
    $clientId = (string) str()->uuid();
    $payload = [
        'owner_id' => 999999,
        'transactions' => [[
            'client_id' => $clientId,
            'type' => 'expense',
            'amount' => 25_000,
            'date' => today()->toDateString(),
            'account_id' => $account->id,
            'category_id' => $category->id,
            'note' => 'Lunch',
        ]],
    ];

    $this->withToken($token)->postJson('/api/v1/transactions/sync', $payload)
        ->assertOk()
        ->assertJsonPath('data.synced.0', $clientId)
        ->assertJsonPath('data.failed', []);
    $transaction = Transaction::query()->where('user_id', $user->id)->where('client_id', $clientId)->firstOrFail();
    $transaction->delete();
    $this->withToken($token)->postJson('/api/v1/transactions/sync', $payload)
        ->assertOk()
        ->assertJsonPath('data.synced.0', $clientId);

    expect(Transaction::withTrashed()->where('user_id', $user->id)->where('client_id', $clientId)->count())->toBe(1)
        ->and($transaction->fresh()->trashed())->toBeTrue();
    Notification::assertSentTo($user, FinanceActivityNotification::class, fn (FinanceActivityNotification $notification): bool => $notification->toArray($user)['title_key'] === 'notification_offline_synced');
});

it('reports invalid batch items independently and caps the request batch at fifty', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $foreignAccount = Account::query()->create(['user_id' => $other->id, 'name' => 'Private', 'type' => 'cash']);
    $foreignCategory = Category::query()->create(['user_id' => $other->id, 'name' => 'Private', 'type' => 'expense']);
    $token = $user->createToken('offline validation')->plainTextToken;
    $clientId = (string) str()->uuid();

    $this->withToken($token)->postJson('/api/v1/transactions/sync', ['transactions' => [[
        'client_id' => $clientId,
        'type' => 'expense',
        'amount' => 10_000,
        'date' => today()->toDateString(),
        'account_id' => $foreignAccount->id,
        'category_id' => $foreignCategory->id,
    ]]])->assertOk()
        ->assertJsonPath('data.synced', [])
        ->assertJsonPath('data.failed.0.client_id', $clientId)
        ->assertJsonPath('data.failed.0.code', 'validation_failed');

    $this->withToken($token)->postJson('/api/v1/transactions/sync', ['transactions' => array_fill(0, 51, [])])
        ->assertUnprocessable();
});
