<?php

use Illuminate\Support\Facades\Blade;

it('renders validation message presentation and forwards caller classes and attributes', function () {
    $html = Blade::render('<x-forms.error class="mt-1" aria-live="polite">The amount is required.</x-forms.error>');

    expect($html)
        ->toContain('<p')
        ->toContain('text-xs')
        ->toContain('text-red-500')
        ->toContain('mt-1')
        ->toContain('aria-live="polite"')
        ->toContain('The amount is required.');
});
