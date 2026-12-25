<?php

use App\Models\MobilePushToken;
use App\Models\User;

it('registers an encrypted native push token and lets its owner revoke it', function () {
    $user = User::factory()->create();
    $token = str_repeat('push-token-', 8);

    $this->postJson('/api/v1/devices/push-token', ['token' => $token, 'platform' => 'android'])
        ->assertUnauthorized();

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/devices/push-token', ['token' => $token, 'platform' => 'android'])
        ->assertOk()
        ->assertJsonPath('data.registered', true);

    $record = MobilePushToken::query()->firstOrFail();
    expect($record->user_id)->toBe($user->id)
        ->and($record->token)->toBe($token)
        ->and($record->getRawOriginal('token'))->not->toBe($token);

    $this->deleteJson('/api/v1/devices/push-token', ['token' => $token])
        ->assertOk()
        ->assertJsonPath('data.registered', false);
    expect(MobilePushToken::query()->count())->toBe(0);
});

it('updates an existing token registration, validates platforms, and prevents cross-account revocation', function () {
    $firstUser = User::factory()->create();
    $secondUser = User::factory()->create();
    $token = str_repeat('native-device-token-', 3);

    $this->actingAs($firstUser, 'sanctum')
        ->postJson('/api/v1/devices/push-token', ['token' => $token, 'platform' => 'android'])
        ->assertOk();
    $this->actingAs($secondUser, 'sanctum')
        ->postJson('/api/v1/devices/push-token', ['token' => $token, 'platform' => 'ios'])
        ->assertOk();

    expect(MobilePushToken::query()->count())->toBe(1)
        ->and(MobilePushToken::query()->firstOrFail()->user_id)->toBe($secondUser->id)
        ->and(MobilePushToken::query()->firstOrFail()->platform)->toBe('ios');

    $this->actingAs($firstUser, 'sanctum')
        ->deleteJson('/api/v1/devices/push-token', ['token' => $token])
        ->assertOk();
    expect(MobilePushToken::query()->count())->toBe(1);

    $this->postJson('/api/v1/devices/push-token', ['token' => 'tiny', 'platform' => 'web'])
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed');
});
