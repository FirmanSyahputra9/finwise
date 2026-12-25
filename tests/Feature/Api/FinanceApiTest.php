<?php

use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;

it('lists and changes owned accounts without accepting opening balance input', function () {
    $user = User::factory()->create();
    $token = $user->createToken('account test')->plainTextToken;

    $created = $this->withToken($token)->postJson('/api/v1/accounts', [
        'name' => 'Dompet',
        'type' => 'cash',
        'opening_balance' => 750_000,
    ]);

    $created->assertCreated()
        ->assertJsonPath('data.name', 'Dompet')
        ->assertJsonPath('data.type', 'cash')
        ->assertJsonMissingPath('data.opening_balance');

    $account = Account::query()->where('user_id', $user->id)->firstOrFail();
    expect($account->opening_balance)->toBe(0);

    $this->withToken($token)->patchJson("/api/v1/accounts/{$account->id}", ['name' => 'Tunai'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Tunai');

    $this->withToken($token)->getJson('/api/v1/accounts?per_page=10')
        ->assertOk()
        ->assertJsonPath('data.0.balance', 0)
        ->assertJsonPath('meta.total', 1);
});

it('hides another user account and rejects deleting an account with any transaction', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $account = Account::query()->create(['user_id' => $owner->id, 'name' => 'Bank', 'type' => 'bank']);
    $category = Category::query()->create(['user_id' => $owner->id, 'name' => 'Gaji', 'type' => 'income']);
    Transaction::query()->create([
        'user_id' => $owner->id,
        'account_id' => $account->id,
        'category_id' => $category->id,
        'type' => 'income',
        'amount' => 100_000,
        'date' => today(),
    ]);
    $token = $other->createToken('owner check')->plainTextToken;

    $this->withToken($token)->getJson("/api/v1/accounts/{$account->id}")->assertNotFound();
    $this->withToken($token)->deleteJson("/api/v1/accounts/{$account->id}")->assertNotFound();

    $this->app['auth']->forgetGuards();
    $ownerToken = $owner->createToken('account delete check')->plainTextToken;
    $this->withToken($ownerToken)->deleteJson("/api/v1/accounts/{$account->id}")
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');

    expect($account->fresh()->trashed())->toBeFalse();
});

it('filters and updates owned categories while keeping category type immutable', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $expense = Category::query()->create(['user_id' => $user->id, 'name' => 'Makan', 'type' => 'expense']);
    Category::query()->create(['user_id' => $user->id, 'name' => 'Gaji', 'type' => 'income']);
    $foreign = Category::query()->create(['user_id' => $other->id, 'name' => 'Private', 'type' => 'expense']);
    $token = $user->createToken('category test')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/categories?type=expense')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $expense->id);

    $this->withToken($token)->patchJson("/api/v1/categories/{$expense->id}", ['name' => 'Belanja'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Belanja');

    $this->withToken($token)->putJson("/api/v1/categories/{$expense->id}", ['name' => 'Belanja', 'type' => 'income'])
        ->assertUnprocessable();
    $this->withToken($token)->getJson("/api/v1/categories/{$foreign->id}")->assertNotFound();
});

it('soft deletes a category and its active budget through the shared retention service', function () {
    $user = User::factory()->create();
    $category = Category::query()->create(['user_id' => $user->id, 'name' => 'Transportasi', 'type' => 'expense']);
    $budget = Budget::query()->create([
        'user_id' => $user->id,
        'category_id' => $category->id,
        'amount' => 250_000,
        'month' => now()->month,
        'year' => now()->year,
    ]);
    $token = $user->createToken('category deletion')->plainTextToken;

    $this->withToken($token)->deleteJson("/api/v1/categories/{$category->id}")->assertNoContent();

    expect($category->fresh()->trashed())->toBeTrue()
        ->and($budget->fresh()->trashed())->toBeTrue();
});
