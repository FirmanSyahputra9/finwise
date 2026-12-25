<?php

use App\Models\Budget;
use App\Models\Category;
use App\Models\User;

it('sets the monthly ceiling and refuses category allocations above it', function () {
    $user = User::factory()->create();
    $token = $user->createToken('budget test')->plainTextToken;
    $first = Category::query()->create(['user_id' => $user->id, 'name' => 'Makan', 'type' => 'expense']);
    $second = Category::query()->create(['user_id' => $user->id, 'name' => 'Transport', 'type' => 'expense']);

    $this->withToken($token)->getJson('/api/v1/monthly-budget-limit')
        ->assertOk()
        ->assertJsonPath('data.amount', null);
    $this->withToken($token)->putJson('/api/v1/monthly-budget-limit', ['amount' => 1_000_000])
        ->assertOk()
        ->assertJsonPath('data.amount', 1_000_000);
    $this->withToken($token)->postJson('/api/v1/budgets', ['category_id' => $first->id, 'amount' => 800_000])
        ->assertCreated()
        ->assertJsonPath('data.spent', 0);
    $this->withToken($token)->postJson('/api/v1/budgets', ['category_id' => $second->id, 'amount' => 300_000])
        ->assertUnprocessable()
        ->assertJsonPath('error.errors.amount.0', __('api.allocation_exceeds_limit'));

    expect(Budget::query()->where('user_id', $user->id)->count())->toBe(1);
});

it('requires the monthly ceiling and prevents lowering it below current allocations', function () {
    $user = User::factory()->create();
    $token = $user->createToken('monthly limit test')->plainTextToken;
    $category = Category::query()->create(['user_id' => $user->id, 'name' => 'Makan', 'type' => 'expense']);

    $this->withToken($token)->postJson('/api/v1/budgets', ['category_id' => $category->id, 'amount' => 200_000])
        ->assertUnprocessable()
        ->assertJsonPath('error.errors.amount.0', __('api.monthly_budget_required'));
    $this->withToken($token)->putJson('/api/v1/monthly-budget-limit', ['amount' => 500_000])->assertOk();
    $this->withToken($token)->postJson('/api/v1/budgets', ['category_id' => $category->id, 'amount' => 400_000])->assertCreated();

    $this->withToken($token)->putJson('/api/v1/monthly-budget-limit', ['amount' => 300_000])
        ->assertUnprocessable()
        ->assertJsonPath('error.errors.amount.0', __('api.allocation_exceeds_limit'));
    $this->withToken($token)->getJson('/api/v1/monthly-budget-limit')->assertJsonPath('data.amount', 500_000);
});

it('restores an existing trashed category budget instead of creating a duplicate', function () {
    $user = User::factory()->create();
    $token = $user->createToken('restore budget test')->plainTextToken;
    $category = Category::query()->create(['user_id' => $user->id, 'name' => 'Makan', 'type' => 'expense']);
    $this->withToken($token)->putJson('/api/v1/monthly-budget-limit', ['amount' => 1_000_000])->assertOk();
    $created = $this->withToken($token)->postJson('/api/v1/budgets', ['category_id' => $category->id, 'amount' => 400_000]);
    $created->assertCreated();
    $id = $created->json('data.id');

    $this->withToken($token)->deleteJson("/api/v1/budgets/{$id}")->assertNoContent();
    $restored = $this->withToken($token)->postJson('/api/v1/budgets', ['category_id' => $category->id, 'amount' => 250_000]);

    $restored->assertCreated()->assertJsonPath('data.id', $id)->assertJsonPath('data.amount', 250_000);
    expect(Budget::withTrashed()->where('user_id', $user->id)->count())->toBe(1)
        ->and(Budget::query()->where('user_id', $user->id)->count())->toBe(1);
});
