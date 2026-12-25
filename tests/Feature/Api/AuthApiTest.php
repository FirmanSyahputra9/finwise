<?php

use App\Models\Account;
use App\Models\User;
use App\Notifications\ApiVerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

it('creates a bearer token for a verified user and revokes the current token on logout', function () {
    $user = User::factory()->create();

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => 'Pixel test',
    ]);

    $login->assertOk()
        ->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonPath('data.user.email', $user->email);

    $token = $login->json('data.token');

    $this->withToken($token)->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id);

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    expect($user->tokens()->count())->toBe(0);
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
});

it('does not issue a token to an unverified user', function () {
    $user = User::factory()->unverified()->create();

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => 'Android',
    ])->assertForbidden()
        ->assertJsonPath('error.code', 'email_not_verified');
});

it('verifies an email through a signed API link without a session', function () {
    $user = User::factory()->unverified()->create();
    $url = URL::temporarySignedRoute(
        'api.v1.auth.verification.verify',
        now()->addMinutes(5),
        ['id' => $user->id, 'hash' => sha1($user->email)],
    );

    $this->getJson($url)->assertOk();
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('resends verification for unverified accounts without revealing whether an email exists', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $knownEmail = $this->postJson('/api/v1/auth/email/verification-notification', ['email' => $user->email]);
    $unknownEmail = $this->postJson('/api/v1/auth/email/verification-notification', ['email' => 'missing@example.test']);

    $knownEmail->assertAccepted()->assertExactJson($unknownEmail->json());
    Notification::assertSentTo($user, ApiVerifyEmail::class);
});

it('returns the shared API validation error shape and honors Accept-Language', function () {
    $this->withHeaders(['Accept-Language' => 'ja-JP,ja;q=0.9'])
        ->postJson('/api/v1/auth/login', [])
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonPath('error.message', '送信されたデータが無効です。')
        ->assertJsonStructure(['error' => ['message', 'code', 'errors' => ['email', 'password', 'device_name']]]);
});

it('registers an account, seeds its default finance data, and requests email verification', function () {
    Notification::fake();

    $this->postJson('/api/v1/auth/register', [
        'name' => 'API User',
        'email' => 'api-user@example.test',
        'password' => 'secure-pass-123',
        'password_confirmation' => 'secure-pass-123',
    ])->assertCreated()
        ->assertJsonPath('data.user.email', 'api-user@example.test')
        ->assertJsonPath('data.user.email_verified_at', null);

    $user = User::query()->where('email', 'api-user@example.test')->firstOrFail();
    expect(Account::query()->where('user_id', $user->id)->exists())->toBeTrue();
    Notification::assertSentTo($user, ApiVerifyEmail::class);
});
