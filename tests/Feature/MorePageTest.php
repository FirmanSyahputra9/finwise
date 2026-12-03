<?php

use App\Livewire\More;
use App\Models\User;
use Livewire\Livewire;

it('shows the custom quiz icon on the more page', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(More::class)
        ->assertSee('viewBox="0 0 240 240"', false)
        ->assertSee('fill="#534AB7"', false);
});
