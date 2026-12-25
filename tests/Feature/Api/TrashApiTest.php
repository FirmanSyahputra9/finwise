<?php

use App\Models\SavingsGoal;
use App\Models\User;

it('lists recent trash, restores within retention, and hides another user trash', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $goal = SavingsGoal::query()->create(['user_id' => $owner->id, 'name' => 'Trip', 'target_amount' => 2_000_000]);
    $goal->delete();
    $ownerToken = $owner->createToken('trash owner')->plainTextToken;
    $otherToken = $other->createToken('trash other')->plainTextToken;

    $this->withToken($ownerToken)->getJson('/api/v1/trash')
        ->assertOk()
        ->assertJsonPath('data.0.type', 'goal')
        ->assertJsonPath('data.0.id', $goal->id);

    $this->app['auth']->forgetGuards();
    $this->withToken($otherToken)->postJson("/api/v1/trash/goal/{$goal->id}/restore")->assertNotFound();

    $this->app['auth']->forgetGuards();
    $this->withToken($ownerToken)->postJson("/api/v1/trash/goal/{$goal->id}/restore")
        ->assertOk()
        ->assertJsonPath('data.type', 'goal');
    expect($goal->fresh()->trashed())->toBeFalse();
});

it('excludes expired trash and permanently deletes selected or all trashed rows', function () {
    $user = User::factory()->create();
    $expired = SavingsGoal::query()->create(['user_id' => $user->id, 'name' => 'Expired', 'target_amount' => 2_000_000]);
    $expired->delete();
    $expired->forceFill(['deleted_at' => now()->subDays(4)])->save();
    $goal = SavingsGoal::query()->create(['user_id' => $user->id, 'name' => 'Trip', 'target_amount' => 2_000_000]);
    $goal->delete();
    $token = $user->createToken('trash retention')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/trash')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $goal->id);
    $this->withToken($token)->postJson("/api/v1/trash/goal/{$expired->id}/restore")->assertNotFound();
    $this->withToken($token)->deleteJson("/api/v1/trash/goal/{$goal->id}")->assertNoContent();
    expect(SavingsGoal::withTrashed()->whereKey($goal->id)->exists())->toBeFalse();

    $another = SavingsGoal::query()->create(['user_id' => $user->id, 'name' => 'Old', 'target_amount' => 2_000_000]);
    $another->delete();
    $this->withToken($token)->deleteJson('/api/v1/trash')->assertNoContent();
    expect(SavingsGoal::withTrashed()->whereKey($expired->id)->exists())->toBeFalse()
        ->and(SavingsGoal::withTrashed()->whereKey($another->id)->exists())->toBeFalse();
});
