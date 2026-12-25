<?php

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;

it('returns dashboard and offline snapshot data only for the token owner', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    Account::query()->create(['user_id' => $owner->id, 'name' => 'Owner cash', 'type' => 'cash']);
    Account::query()->create(['user_id' => $other->id, 'name' => 'Secret bank', 'type' => 'bank']);
    $token = $owner->createToken('overview test')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonPath('data.accounts.0.name', 'Owner cash')
        ->assertJsonMissing(['name' => 'Secret bank']);
    $this->withToken($token)->getJson('/api/v1/finance/offline-snapshot')
        ->assertOk()
        ->assertJsonPath('data.userId', $owner->id)
        ->assertJsonMissing(['name' => 'Secret bank']);
});

it('returns analysis buckets with owner-scoped category filters', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $account = Account::query()->create(['user_id' => $owner->id, 'name' => 'Cash', 'type' => 'cash']);
    $income = Category::query()->create(['user_id' => $owner->id, 'name' => 'Salary', 'type' => 'income']);
    $expense = Category::query()->create(['user_id' => $owner->id, 'name' => 'Food', 'type' => 'expense']);
    $foreign = Category::query()->create(['user_id' => $other->id, 'name' => 'Private', 'type' => 'income']);
    Transaction::query()->create([
        'user_id' => $owner->id,
        'account_id' => $account->id,
        'category_id' => $income->id,
        'type' => 'income',
        'amount' => 800_000,
        'date' => today(),
    ]);
    Transaction::query()->create([
        'user_id' => $owner->id,
        'account_id' => $account->id,
        'category_id' => $expense->id,
        'type' => 'expense',
        'amount' => 120_000,
        'date' => today(),
    ]);
    $token = $owner->createToken('analysis test')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/analysis?period=monthly&average_mode=active&income_category_ids%5B0%5D='.$income->id)
        ->assertOk()
        ->assertJsonPath('data.period', 'monthly')
        ->assertJsonPath('data.totals.income', 800_000)
        ->assertJsonPath('data.totals.expense', 120_000)
        ->assertJsonPath('data.averages.income', 800_000)
        ->assertJsonCount(6, 'data.rows');

    $this->withToken($token)->getJson('/api/v1/analysis?income_category_ids%5B0%5D='.$foreign->id)
        ->assertUnprocessable();
});
