<?php

use Illuminate\Support\Facades\Blade;

it('renders a button variant and forwards caller attributes and slot content', function () {
    $html = Blade::render(<<<'BLADE'
<x-ui.button type="submit" variant="danger" wire:click="remove(7)" data-confirm="Remove it?" class="w-full">
    Remove
</x-ui.button>
BLADE);

    expect($html)
        ->toContain('type="submit"')
        ->toContain('wire:click="remove(7)"')
        ->toContain('data-confirm="Remove it?"')
        ->toContain('button-danger')
        ->toContain('w-full')
        ->toContain('Remove');
});

it('defaults to a non-submit primary button', function () {
    $html = Blade::render('<x-ui.button aria-label="Save">Save</x-ui.button>');

    expect($html)
        ->toContain('type="button"')
        ->toContain('button-primary')
        ->toContain('aria-label="Save"');
});

it('renders toggle states and size styles while forwarding state attributes', function () {
    $html = Blade::render(<<<'BLADE'
<x-ui.button variant="toggle-active" size="xs" aria-pressed="true" wire:click="select">Daily</x-ui.button>
<x-ui.button variant="toggle-inactive" size="md" aria-pressed="false">Weekly</x-ui.button>
BLADE);

    expect($html)
        ->toContain('bg-main text-on-main px-3 py-1.5 text-[10px] font-medium')
        ->toContain('aria-pressed="true"')
        ->toContain('wire:click="select"')
        ->toContain('text-dark/70 px-3 py-2 text-sm font-medium')
        ->toContain('aria-pressed="false"');
});

it('renders a game shortcut while forwarding caller events and named slots', function () {
    $html = Blade::render(<<<'BLADE'
<x-menu.game-launch-link href="/sudoku" game-name="Sudoku" game-icon="sudoku" x-on:click="launchGame($event)" data-track="game" class="relative">
    <x-slot:icon><span class="game-icon">Icon</span></x-slot:icon>
    Sudoku
    <x-slot:badge><span class="room-badge">2</span></x-slot:badge>
</x-menu.game-launch-link>
BLADE);

    expect($html)
        ->toContain('href="/sudoku"')
        ->toContain('data-game-name="Sudoku"')
        ->toContain('data-game-icon="sudoku"')
        ->toContain('x-on:click="launchGame($event)"')
        ->toContain('data-track="game"')
        ->toContain('menu-link')
        ->toContain('relative')
        ->toContain('data-fit-amount')
        ->toContain('game-icon')
        ->toContain('room-badge');
});
