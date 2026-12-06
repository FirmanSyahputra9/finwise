<?php

use App\Livewire\More;
use App\Models\User;
use Livewire\Livewire;

it('shows the custom quiz icon on the more page', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(More::class)
        ->assertSee('viewBox="0 0 240 240"', false)
        ->assertSee('fill="#534AB7"', false)
        ->assertSee('data-game-icon="bloom"', false)
        ->assertSee('data-fit-amount data-fit-min-size="10" class="block min-w-0 flex-1 whitespace-nowrap">Bloom Garden</span>', false)
        ->assertSee('data-fit-amount data-fit-min-size="10" class="block min-w-0 flex-1 whitespace-nowrap">'.e(__('ui.mario_game')).'</span>', false);
});

it('shows a localized exit to More on feature pages opened from More', function () {
    $this->actingAs(User::factory()->create());

    foreach (['categories', 'quiz', 'chat', 'updates'] as $route) {
        $this->get(route($route))
            ->assertOk()
            ->assertSee('href="'.route('more').'"', false)
            ->assertSee('aria-label="'.__('ui.sudoku_exit_app').'"', false)
            ->assertSeeInOrder(['aria-label="'.__('ui.sudoku_exit_app').'"', '<h1']);
    }
});
