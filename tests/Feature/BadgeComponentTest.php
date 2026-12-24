<?php

use Illuminate\Support\Facades\Blade;

it('renders a neutral badge and forwards caller attributes', function () {
    $html = Blade::render('<x-ui.badge data-status="active" class="font-medium">Active</x-ui.badge>');

    expect($html)
        ->toContain('data-status="active"')
        ->toContain('rounded-full bg-light px-2 py-1 text-xs')
        ->toContain('font-medium')
        ->toContain('Active');
});

it('renders the success badge variant', function () {
    expect(Blade::render('<x-ui.badge variant="success">Completed</x-ui.badge>'))
        ->toContain('bg-emerald-100')
        ->toContain('text-emerald-800')
        ->toContain('Completed');
});
