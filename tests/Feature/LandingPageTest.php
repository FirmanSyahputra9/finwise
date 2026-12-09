<?php

use App\Livewire\LandingLanguage;
use App\Models\User;
use Livewire\Livewire;

it('shows the public landing page and registered user count', function () {
    User::factory()->count(3)->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee(__('ui.landing_headline'))
        ->assertSee(route('pwa.manifest'), false)
        ->assertSee('rel="apple-touch-icon" sizes="180x180"', false)
        ->assertSee('data-landing-install', false)
        ->assertSee(__('ui.install_app'))
        ->assertSee('aria-label="'.__('ui.light').'"', false)
        ->assertSee('aria-label="'.__('ui.dark').'"', false)
        ->assertSee('aria-label="'.__('ui.pattern_none').'"', false)
        ->assertSee('3')
        ->assertSee(route('register'));
});

it('shows the landing page to signed-in users with a dashboard link', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertOk()
        ->assertSee(__('ui.landing_headline'))
        ->assertSee(__('ui.landing_dashboard'))
        ->assertSee(route('dashboard'));
});

it('lets guests change the landing language', function () {
    Livewire::test(LandingLanguage::class)
        ->set('language', 'en')
        ->assertRedirect(route('home'));

    $this->withSession(['locale' => 'en'])->get(route('home'))
        ->assertOk()
        ->assertSee('Your money. Your goals. Clearer.');
});

it('rejects unsupported landing languages', function () {
    Livewire::test(LandingLanguage::class)
        ->set('language', 'fr')
        ->assertSet('language', 'id')
        ->assertNoRedirect();
});
