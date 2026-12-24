<?php

use Illuminate\Support\Facades\Blade;

it('renders the requested input type and forwards caller attributes', function () {
    $html = Blade::render('<x-forms.input id="date" name="date" type="date" wire:model="date" data-offline-field="date" class="field mt-1" />');

    expect($html)
        ->toContain('id="date"')
        ->toContain('name="date"')
        ->toContain('type="date"')
        ->toContain('wire:model="date"')
        ->toContain('data-offline-field="date"')
        ->toContain('class="field mt-1"');
});

it('defaults to a text input', function () {
    expect(Blade::render('<x-forms.input id="note" name="note" />'))
        ->toContain('type="text"');
});
