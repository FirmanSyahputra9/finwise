<?php

use Illuminate\Support\Facades\Blade;

it('renders a menu section heading and forwards its attributes and slot', function () {
    $html = Blade::render(<<<'BLADE'
<x-menu.section title="Games" data-section="games">
    <a href="/sudoku">Sudoku</a>
</x-menu.section>
BLADE);

    expect($html)
        ->toContain('<section data-section="games">')
        ->toContain('<h2 class="mb-3 font-semibold">Games</h2>')
        ->toContain('grid grid-cols-2 gap-3')
        ->toContain('href="/sudoku"')
        ->toContain('Sudoku');
});
