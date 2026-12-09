<?php

use App\Models\User;

it('publishes PNG icons for installed applications and uses the finWise iOS icon', function () {
    $this->get(route('pwa.manifest'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json; charset=utf-8')
        ->assertJsonPath('icons.0.src', '/app/icons/finwise-192.png')
        ->assertJsonPath('icons.0.sizes', '192x192')
        ->assertJsonPath('icons.0.type', 'image/png')
        ->assertJsonPath('icons.1.src', '/app/icons/finwise-512.png')
        ->assertJsonPath('icons.1.sizes', '512x512')
        ->assertJsonPath('icons.1.type', 'image/png');

    expect(getimagesize(public_path('apple-touch-icon.png'))[0])->toBe(180)
        ->and(getimagesize(public_path('apple-touch-icon.png'))[1])->toBe(180)
        ->and(file_get_contents(public_path('favicon.svg')))->toBe(file_get_contents(public_path('icons/finwise.svg')))
        ->and(file_get_contents(public_path('service-worker.js')))
        ->toContain('/app/icons/finwise-180.png')
        ->toContain('/app/icons/finwise-192.png')
        ->toContain('/app/icons/finwise-512.png');

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('rel="apple-touch-icon" sizes="180x180" href="'.asset('app/icons/finwise-180.png').'"', false)
        ->assertSee('rel="manifest"', false);

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('rel="apple-touch-icon" sizes="180x180" href="'.asset('app/icons/finwise-180.png').'"', false);

    $this->get(route('mario'))
        ->assertOk()
        ->assertSee('rel="apple-touch-icon" sizes="180x180" href="'.asset('app/icons/finwise-180.png').'"', false);
});
