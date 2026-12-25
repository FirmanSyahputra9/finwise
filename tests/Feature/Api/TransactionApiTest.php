<?php

use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\FinanceActivityNotification;
use Illuminate\Support\Facades\Notification;

it('creates an expense with integer rupiah and sends the shared budget notifications', function () {
    Notification::fake();
    $user = User::factory()->create();
    $account = Account::query()->create(['user_id' => $user->id, 'name' => 'Dompet', 'type' => 'cash']);
    $category = Category::query()->create(['user_id' => $user->id, 'name' => 'Makan', 'type' => 'expense']);
    Budget::query()->create([
        'user_id' => $user->id,
        'category_id' => $category->id,
        'amount' => 100_000,
        'month' => now()->month,
        'year' => now()->year,
    ]);
    $token = $user->createToken('transaction create')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/transactions', [
        'type' => 'expense',
        'account_id' => $account->id,
        'category_id' => $category->id,
        'amount' => 125_000,
        'date' => today()->toDateString(),
        'note' => 'Groceries',
    ])->assertCreated()
        ->assertJsonPath('data.amount', 125_000)
        ->assertJsonPath('data.category.id', $category->id)
        ->assertJsonPath('data.account.id', $account->id);

    expect(Transaction::query()->where('user_id', $user->id)->firstOrFail()->amount)->toBe(125_000);
    Notification::assertSentTo($user, FinanceActivityNotification::class, fn (FinanceActivityNotification $notification): bool => $notification->toArray($user)['title_key'] === 'notification_saved');
    Notification::assertSentTo($user, FinanceActivityNotification::class, fn (FinanceActivityNotification $notification): bool => $notification->toArray($user)['title_key'] === 'notification_budget_reached');
});

it('records a transfer as one transaction and clears category fields', function () {
    $user = User::factory()->create();
    $source = Account::query()->create(['user_id' => $user->id, 'name' => 'Dompet', 'type' => 'cash']);
    $destination = Account::query()->create(['user_id' => $user->id, 'name' => 'Bank', 'type' => 'bank']);
    $token = $user->createToken('transaction transfer')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/transactions', [
        'type' => 'transfer',
        'account_id' => $source->id,
        'to_account_id' => $destination->id,
        'amount' => 50_000,
        'date' => today()->toDateString(),
    ])->assertCreated()
        ->assertJsonPath('data.type', 'transfer')
        ->assertJsonPath('data.to_account.id', $destination->id)
        ->assertJsonPath('data.category', null);

    expect(Transaction::query()->count())->toBe(1)
        ->and(Transaction::query()->firstOrFail()->category_id)->toBeNull();
});

it('rejects invalid amounts and accounts or categories owned by another user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $foreignAccount = Account::query()->create(['user_id' => $other->id, 'name' => 'Private', 'type' => 'bank']);
    $foreignCategory = Category::query()->create(['user_id' => $other->id, 'name' => 'Private', 'type' => 'expense']);
    $token = $user->createToken('transaction validation')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/transactions', [
        'type' => 'expense',
        'account_id' => $foreignAccount->id,
        'category_id' => $foreignCategory->id,
        'amount' => 10_000_000_000_000,
        'date' => today()->toDateString(),
    ])->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed');

    expect(Transaction::query()->count())->toBe(0);
});

it('filters transaction lists and soft deletes only the owner transaction', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $account = Account::query()->create(['user_id' => $user->id, 'name' => 'Dompet', 'type' => 'cash']);
    $category = Category::query()->create(['user_id' => $user->id, 'name' => 'Makan', 'type' => 'expense']);
    $transaction = Transaction::query()->create([
        'user_id' => $user->id,
        'account_id' => $account->id,
        'category_id' => $category->id,
        'type' => 'expense',
        'amount' => 20_000,
        'date' => today(),
        'note' => 'Lunch',
    ]);
    $token = $user->createToken('transaction filters')->plainTextToken;
    $otherToken = $other->createToken('foreign transaction')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/transactions?type=expense&search=Lunch')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.note', 'Lunch');

    $this->app['auth']->forgetGuards();
    $this->withToken($otherToken)->getJson("/api/v1/transactions/{$transaction->id}")->assertNotFound();

    $this->app['auth']->forgetGuards();
    $this->withToken($token)->deleteJson("/api/v1/transactions/{$transaction->id}")->assertNoContent();
    expect($transaction->fresh()->trashed())->toBeTrue();
});
