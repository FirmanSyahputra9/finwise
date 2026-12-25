<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

it('records a bounded Mario score once per owner session and treats retries idempotently', function () {
    $user = User::factory()->create();
    $sessionId = 'ac0a48d8-6e8d-4ae0-b1f2-712c8de30d82';
    $payload = ['score' => 350, 'session_id' => $sessionId];

    $this->postJson('/api/v1/games/mario/scores', $payload)->assertUnauthorized();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/games/mario/scores', $payload)
        ->assertCreated()
        ->assertJsonPath('data.score', 350)
        ->assertJsonPath('data.duplicate', false);
    $this->postJson('/api/v1/games/mario/scores', ['score' => 999, 'session_id' => $sessionId])
        ->assertOk()
        ->assertJsonPath('data.score', 350)
        ->assertJsonPath('data.duplicate', true);

    expect(DB::table('mario_scores')->where('user_id', $user->id)->count())->toBe(1);
    $this->postJson('/api/v1/games/mario/scores', ['score' => 1000001, 'session_id' => 'ac0a48d8-6e8d-4ae0-b1f2-712c8de30d83'])
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed');
});

it('returns the existing single and cumulative Mario ranking modes', function () {
    $first = User::factory()->create(['name' => 'Pemain A']);
    $second = User::factory()->create(['name' => 'Pemain B']);
    DB::table('mario_scores')->insert([
        ['user_id' => $first->id, 'score' => 300, 'created_at' => now(), 'updated_at' => now()],
        ['user_id' => $first->id, 'score' => 200, 'created_at' => now(), 'updated_at' => now()],
        ['user_id' => $second->id, 'score' => 400, 'created_at' => now(), 'updated_at' => now()],
    ]);

    $this->actingAs($first, 'sanctum')
        ->getJson('/api/v1/games/mario/rankings?mode=single')
        ->assertOk()
        ->assertJsonPath('data.0.user_id', $second->id)
        ->assertJsonPath('data.0.score', 400);
    $this->getJson('/api/v1/games/mario/rankings?mode=cumulative')
        ->assertOk()
        ->assertJsonPath('data.0.user_id', $first->id)
        ->assertJsonPath('data.0.total_score', 500)
        ->assertJsonPath('data.0.games_played', 2);
    $this->getJson('/api/v1/games/mario/rankings?mode=unexpected')->assertUnprocessable();
});
