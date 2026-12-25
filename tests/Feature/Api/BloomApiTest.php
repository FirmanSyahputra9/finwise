<?php

use App\Models\BloomFantasySave;
use App\Models\BloomGameSetting;
use App\Models\BloomGardenSave;
use App\Models\User;

it('returns a safe default Bloom state for an authenticated account without a save', function () {
    $user = User::factory()->create();

    $this->getJson('/api/v1/games/bloom/state')->assertUnauthorized();
    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/games/bloom/state')
        ->assertOk()
        ->assertJsonPath('data.state.fantasy.hunts', 0)
        ->assertJsonPath('data.settings.autoSellerPrice', config('bloom-game.autoSellerPrice'));
});

it('returns only the owner save, prefers Fantasy table state, and applies global settings', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    BloomGardenSave::query()->create([
        'user_id' => $owner->id,
        'game_state' => ['coins' => 120, 'fantasy' => ['wins' => 1]],
        'profile' => ['name' => $owner->name],
        'nickname' => $owner->name,
        'total_coins_earned' => 120,
        'season_coins_earned' => 120,
    ]);
    BloomGardenSave::query()->create([
        'user_id' => $other->id,
        'game_state' => ['coins' => 900],
        'profile' => ['name' => $other->name],
        'nickname' => $other->name,
        'total_coins_earned' => 900,
        'season_coins_earned' => 900,
    ]);
    BloomFantasySave::query()->create(['user_id' => $owner->id, 'fantasy_state' => ['wins' => 7, 'essence' => 12]]);
    BloomGameSetting::store(['autoSellerPrice' => 500]);

    $this->actingAs($owner, 'sanctum')
        ->getJson('/api/v1/games/bloom/state')
        ->assertOk()
        ->assertJsonPath('data.state.coins', 120)
        ->assertJsonPath('data.state.fantasy.wins', 7)
        ->assertJsonPath('data.state.fantasy.essence', 12)
        ->assertJsonPath('data.settings.autoSellerPrice', 500)
        ->assertJsonMissing(['coins' => 900]);
});

it('saves Bloom state through shared validation and persists garden and Fantasy atomically for the token owner', function () {
    $owner = User::factory()->create(['name' => 'Akun Asli']);
    $other = User::factory()->create();
    $state = [
        'coins' => 125,
        'totalCoinsEarned' => 900,
        'season' => ['coinsEarned' => 340, 'startedAt' => 1234],
        'fantasy' => ['wins' => 3, 'essence' => 25, 'creatures' => ['sprout_fox' => 2]],
        'profile' => ['name' => 'Nama Palsu'],
    ];

    $this->putJson('/api/v1/games/bloom/state', ['state' => $state])->assertUnauthorized();
    $this->actingAs($owner, 'sanctum')
        ->putJson('/api/v1/games/bloom/state', ['state' => $state])
        ->assertOk()
        ->assertJsonPath('data.state.coins', 125)
        ->assertJsonPath('data.state.fantasy.wins', 3);

    $garden = BloomGardenSave::query()->where('user_id', $owner->id)->firstOrFail();
    $fantasy = BloomFantasySave::query()->where('user_id', $owner->id)->firstOrFail();
    expect($garden->game_state)->not->toHaveKey('profile')
        ->and($garden->profile['name'])->toBe('Akun Asli')
        ->and($garden->total_coins_earned)->toBe(900)
        ->and($fantasy->fantasy_state['essence'])->toBe(25)
        ->and(BloomGardenSave::query()->where('user_id', $other->id)->exists())->toBeFalse();
});

it('rejects invalid or oversized Bloom states without creating a save', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'sanctum')
        ->putJson('/api/v1/games/bloom/state', ['state' => [
            'coins' => -1,
            'totalCoinsEarned' => 0,
            'season' => ['coinsEarned' => 0],
        ]])
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed');

    $largeState = ['blob' => str_repeat('x', 1_000_001)];
    $this->putJson('/api/v1/games/bloom/state', ['state' => $largeState])
        ->assertUnprocessable();

    expect(BloomGardenSave::query()->where('user_id', $user->id)->exists())->toBeFalse();
});

it('returns season/global Bloom rankings and keeps the token owner visible outside the top 50', function () {
    $owner = User::factory()->create(['name' => 'Pemilik']);
    BloomGardenSave::query()->create([
        'user_id' => $owner->id,
        'game_state' => [],
        'profile' => ['name' => $owner->name],
        'nickname' => $owner->name,
        'total_coins_earned' => 1,
        'season_coins_earned' => 1,
    ]);
    $leaders = User::factory()->count(50)->create();
    foreach ($leaders as $index => $leader) {
        BloomGardenSave::query()->create([
            'user_id' => $leader->id,
            'game_state' => [],
            'profile' => ['name' => $leader->name],
            'nickname' => $leader->name,
            'total_coins_earned' => 1000 - $index,
            'season_coins_earned' => 500 - $index,
        ]);
    }

    $this->getJson('/api/v1/games/bloom/rankings?period=global')->assertUnauthorized();
    $response = $this->actingAs($owner, 'sanctum')->getJson('/api/v1/games/bloom/rankings?period=global');
    $response->assertOk()
        ->assertJsonCount(51, 'data')
        ->assertJsonPath('data.0.coins', 1000)
        ->assertJsonPath('data.50.isMe', true)
        ->assertJsonPath('data.50.coins', 1);

    $this->getJson('/api/v1/games/bloom/rankings?period=season')
        ->assertOk()
        ->assertJsonPath('data.0.coins', 500);
    $this->getJson('/api/v1/games/bloom/rankings?period=all-time')->assertUnprocessable();
});

it('charges server prices once per revision and enforces spirit progression', function () {
    $user = User::factory()->create();
    $base = '/api/v1/games/bloom';
    $state = ['coins' => 5300, 'totalCoinsEarned' => 5300, 'season' => ['coinsEarned' => 5300], 'fantasy' => ['essence' => 0, 'creatures' => ['sprout_fox' => 2]]];
    $this->actingAs($user, 'sanctum')->putJson($base.'/state', ['state' => $state])->assertOk();
    $revision = $this->getJson($base.'/state')->json('data.revision');
    $action = ['revision' => $revision, 'action' => 'buy_essence', 'price' => 1];
    $response = $this->postJson($base.'/actions', $action)->assertOk()->assertJsonPath('data.state.coins', 300);
    $this->postJson($base.'/actions', $action)->assertConflict();
    foreach (['train', 'attribute', 'skill', 'toggle_party', 'buy_auto_seller'] as $name) {
        $action = ['revision' => $response->json('data.revision'), 'action' => $name, 'spirit' => 'sprout_fox', 'attribute' => 'hp'];
        $response = $this->postJson($base.'/actions', $action)->assertOk();
    }
    $response->assertJsonPath('data.state.fantasy.levels.sprout_fox', 2)->assertJsonPath('data.state.fantasy.essence', 2)->assertJsonPath('data.state.coins', 50);
    $this->postJson($base.'/actions', ['action' => 'buy_essence', 'revision' => $response->json('data.revision')])->assertConflict();
});

it('checks Bloom stock and field unlock requirements on the server', function () {
    $user = User::factory()->create();
    $base = '/api/v1/games/bloom';
    $state = ['coins' => 20000, 'totalCoinsEarned' => 20000, 'season' => ['coinsEarned' => 20000],
        'fields' => [['level' => 0, 'unlocked' => true, 'plots' => []], ['level' => 0, 'unlocked' => false, 'plots' => []]],
        'shopState' => ['toolWater' => 1, 'seeds' => [['plantKey' => 'carrot', 'qty' => 1]]]];
    $this->actingAs($user, 'sanctum')->putJson($base.'/state', ['state' => $state])->assertOk();
    $revision = $this->getJson($base.'/state')->json('data.revision');
    $this->postJson($base.'/actions', ['action' => 'unlock_field', 'revision' => $revision])->assertConflict();
    foreach (['buy_seed', 'buy_tool', 'expand_field', 'expand_field', 'expand_field', 'unlock_field', 'buy_pass'] as $name) {
        $response = $this->postJson($base.'/actions', ['revision' => $revision, 'action' => $name, 'index' => 0, 'tool' => 'wateringcan'])->assertOk();
        $revision = $response->json('data.revision');
    }
    $response->assertJsonPath('data.state.inventory.seed_carrot', 1)->assertJsonPath('data.state.inventory.tool_water', 1)
        ->assertJsonPath('data.state.fields.1.unlocked', true)->assertJsonPath('data.state.pass.paidUnlocked', true);
    $this->postJson($base.'/actions', ['revision' => $revision, 'action' => 'buy_seed', 'index' => 0])->assertConflict();
});
