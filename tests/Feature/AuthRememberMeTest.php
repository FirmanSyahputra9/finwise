<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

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
