<?php

use App\Models\User;

it('shows the public landing page and registered user count', function () {
    User::factory()->count(3)->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee(__('ui.landing_headline'))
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
