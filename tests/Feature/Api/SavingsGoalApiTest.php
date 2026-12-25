<?php

use App\Models\SavingsGoal;
use App\Models\User;

it('creates, updates, contributes to, and lists an owned savings goal', function () {
    $user = User::factory()->create();
    $token = $user->createToken('savings goal test')->plainTextToken;
    $created = $this->withToken($token)->postJson('/api/v1/savings-goals', [
        'name' => 'Dana darurat',
        'target_amount' => 1_000_000,
        'target_date' => today()->addMonth()->toDateString(),
        'saved_amount' => 900_000,
    ]);

    $created->assertCreated()
        ->assertJsonPath('data.saved_amount', 0)
        ->assertJsonPath('data.remaining_amount', 1_000_000)
        ->assertJsonPath('data.progress_percent', 0);
    $id = $created->json('data.id');

    $this->withToken($token)->patchJson("/api/v1/savings-goals/{$id}", [
        'name' => 'Dana darurat keluarga',
    ])->assertOk()->assertJsonPath('data.name', 'Dana darurat keluarga');

    $this->withToken($token)->postJson("/api/v1/savings-goals/{$id}/contributions", ['amount' => 250_000])
        ->assertOk()
        ->assertJsonPath('data.saved_amount', 250_000)
        ->assertJsonPath('data.remaining_amount', 750_000)
        ->assertJsonPath('data.progress_percent', 25);

    $this->withToken($token)->getJson('/api/v1/savings-goals')
        ->assertOk()
        ->assertJsonPath('meta.total', 1);
});

it('rejects future-invalid or foreign savings-goal operations and soft deletes an owned goal', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $goal = SavingsGoal::query()->create([
        'user_id' => $owner->id,
        'name' => 'Laptop',
        'target_amount' => 3_000_000,
    ]);
    $token = $other->createToken('foreign goal')->plainTextToken;

    $this->withToken($token)->getJson("/api/v1/savings-goals/{$goal->id}")->assertNotFound();
    $this->withToken($token)->deleteJson("/api/v1/savings-goals/{$goal->id}")->assertNotFound();
    $this->withToken($token)->postJson('/api/v1/savings-goals', [
        'name' => 'Invalid',
        'target_amount' => 0,
        'target_date' => today()->subDay()->toDateString(),
    ])->assertUnprocessable();

    $this->app['auth']->forgetGuards();
    $ownerToken = $owner->createToken('owned goal')->plainTextToken;
    $this->withToken($ownerToken)->deleteJson("/api/v1/savings-goals/{$goal->id}")->assertNoContent();
    expect($goal->fresh()->trashed())->toBeTrue();
});
