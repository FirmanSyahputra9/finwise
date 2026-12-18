<?php

use App\Models\User;
use App\Notifications\FinwiseVerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

it('sets the remember me cookie lifetime to seven days', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);
    $requestedAt = now()->timestamp;

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
        'remember' => '1',
    ])->assertRedirect(route('dashboard'));

    $rememberCookie = collect($response->headers->getCookies())
        ->first(fn ($cookie) => $cookie->getName() === app('auth')->guard()->getRecallerName());

    expect($rememberCookie)->not->toBeNull()
        ->and($rememberCookie->getExpiresTime())->toBeGreaterThanOrEqual($requestedAt + (7 * 24 * 60 * 60))
        ->toBeLessThanOrEqual($requestedAt + (7 * 24 * 60 * 60) + 2);
});

it('sends email verification to newly registered users', function () {
    Notification::fake();

    $response = $this->post(route('register.store'), [
        'name' => 'Verification User',
        'email' => 'verification@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect(route('verification.notice'));

    $user = User::where('email', 'verification@example.com')->firstOrFail();
    expect($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, FinwiseVerifyEmail::class);
});

it('renders resend cooldown on the verification page', function () {
    $user = User::factory()->create(['email_verified_at' => null]);

    $this->actingAs($user)
        ->withSession(['verification_resend_available_at' => now()->addMinute()->timestamp])
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertSee('x-data="{ remaining:', false)
        ->assertSee('String(remaining)', false);
});
